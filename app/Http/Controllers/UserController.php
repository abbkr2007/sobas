<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\User;
use App\Services\AcademicSessionService;
use App\Models\AcademicSession;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $users = User::where('user_type', 'user')->with('academicSession')
                ->select(['id','mat_id','academic_session_id','first_name','last_name','email','phone_number','plain_password']);

            app(AcademicSessionService::class)->scope($users);

            return DataTables::of($users)
                ->addIndexColumn()
                ->addColumn('academic_session', function ($row) {
                    return $row->academicSession ? $row->academicSession->label : 'Legacy';
                })
                ->addColumn('full_name', function ($row) {
                    return '<span class="editable" contenteditable="true" data-id="'.$row->id.'" data-column="first_name">'.e($row->first_name).'</span> '.
                           '<span class="editable" contenteditable="true" data-id="'.$row->id.'" data-column="last_name">'.e($row->last_name).'</span>';
                })
                ->addColumn('email', fn($row) => '<span class="editable" contenteditable="true" data-id="'.$row->id.'" data-column="email">'.e($row->email).'</span>')
                ->addColumn('phone_number', fn($row) => '<span class="editable" contenteditable="true" data-id="'.$row->id.'" data-column="phone_number">'.e($row->phone_number).'</span>')
                ->addColumn('plain_password', fn($row) => '<span class="editable" contenteditable="true" data-id="'.$row->id.'" data-column="plain_password">'.e($row->plain_password).'</span>')
                ->rawColumns(['academic_session','full_name','email','phone_number','plain_password'])
                ->make(true);
        }

        return view('users.index', [
            'sessions' => \App\Models\AcademicSession::orderByDesc('start_year')->get(),
            'activeSession' => app(AcademicSessionService::class)->viewing(),
        ]);
    }

    public function export(Request $request)
    {
        $data = $request->validate([
            'academic_session_id' => 'required|exists:academic_sessions,id',
        ]);

        $session = app(AcademicSessionService::class)->viewing();
        abort_unless($session && (int) $session->id === (int) $data['academic_session_id'], 409, 'The viewing session changed. Reload this page.');
        $users = User::where('user_type', 'user')->where('academic_session_id', $session->id)
            ->orderBy('mat_id')
            ->get(['id', 'mat_id', 'first_name', 'last_name', 'email', 'phone_number', 'plain_password']);

        $filename = 'users_' . $session->start_year . '_' . ($session->end_year) . '.csv';

        return response()->streamDownload(function () use ($users, $session) {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['ID', 'Matric No', 'Session', 'First Name', 'Last Name', 'Email', 'Phone Number', 'Plain Password']);

            foreach ($users as $user) {
                fputcsv($output, [
                    $user->id,
                    $user->mat_id,
                    $session->label,
                    $user->first_name,
                    $user->last_name,
                    $user->email,
                    $user->phone_number,
                    $user->plain_password,
                ]);
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function inlineUpdate(Request $request)
    {
        $target = $request->validate([
            'id' => ['required', 'integer', 'min:1'],
            'column' => ['bail', 'required', 'string', Rule::in(['mat_id', 'first_name', 'last_name', 'email', 'phone_number', 'plain_password'])],
        ]);
        $user = app(AcademicSessionService::class)->scope(User::where('user_type', 'user'))->findOrFail($target['id']);
        $column = $target['column'];
        $rules = [
            'mat_id' => ['present', 'nullable', 'string', 'max:255', Rule::unique('users', 'mat_id')->ignore($user)],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'phone_number' => ['present', 'nullable', 'string', 'max:255'],
            'plain_password' => ['present', 'nullable', 'string', 'regex:/\A[^\x00]{1,72}\z/'],
        ];
        if ($column === 'email' && Schema::hasTable('admin_users')) {
            $rules['email'][] = 'unique:admin_users,email';
        }

        $data = $request->validate(['value' => $rules[$column]], [
            'value.regex' => 'Use a password up to 72 bytes with no null characters.',
        ], ['value' => str_replace('_', ' ', $column)]);
        $value = $data['value'];

        if ($column === 'mat_id' && $value !== $user->mat_id && filled($user->mat_id)
            && Application::where('application_id', $user->mat_id)->exists()) {
            throw ValidationException::withMessages(['value' => 'This matric number is linked to an existing application.']);
        }

        $user->{$column} = $value;
        if ($column === 'plain_password' && $value !== null) {
            $user->password = Hash::make($value);
        }

        try {
            $user->save();
        } catch (QueryException $exception) {
            if ((string) $exception->getCode() !== '23000') {
                throw $exception;
            }

            throw ValidationException::withMessages(['value' => 'This value conflicts with an existing record.']);
        }

        return response()->json(['success' => true]);
    }

    public function destroy($id)
    {
        $user = app(AcademicSessionService::class)->scope(User::where('user_type', 'user'))->findOrFail($id);
        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'User deleted successfully.',
        ]);
    }

    public function destroyBySession(Request $request)
    {
        $data = $request->validate([
            'academic_session_id' => 'required|exists:academic_sessions,id',
        ]);

        $session = app(AcademicSessionService::class)->viewing();
        abort_unless($session && (int) $session->id === (int) $data['academic_session_id'], 409, 'The viewing session changed. Reload this page.');

        $users = User::where('user_type', 'user')->where('academic_session_id', $session->id);

        $count = $users->count();
        $users->delete();

        return response()->json([
            'success' => true,
            'count' => $count,
            'message' => $count . ' users from ' . $session->label . ' were deleted.',
        ]);
    }
}
