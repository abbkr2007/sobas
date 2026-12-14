<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\TuitionPayment;
use App\Services\AcademicSessionService;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PaymentHistoryController extends Controller
{
    public function index(Request $request)
    {
        return $this->historyView($request, null, true);
    }

    public function applicantIndex(Request $request)
    {
        $this->authorizeApplicant();

        return $this->historyView($request, auth()->id(), false);
    }

    private function historyView(Request $request, ?int $userId, bool $isAdmin)
    {
        $type = in_array($request->input('type'), ['application', 'confirmation', 'tuition'], true)
            ? $request->input('type')
            : null;
        $status = in_array($request->input('status'), ['success', 'pending', 'failed'], true)
            ? $request->input('status')
            : null;
        $viewingSession = $isAdmin ? app(AcademicSessionService::class)->viewing() : null;
        $sessionId = $isAdmin ? ($viewingSession ? $viewingSession->id : 0) : null;

        $applicationPayments = DB::table('payments')
            ->leftJoin('users', 'users.id', '=', 'payments.user_id');
        if ($userId !== null) {
            $applicationPayments->where('payments.user_id', $userId);
        } elseif ($sessionId !== null) {
            $applicationPayments->where('users.academic_session_id', $sessionId);
        }

        $this->selectHistoryColumns($applicationPayments, 'payments', 'users.email')
            ->selectRaw("'application' as source, 'Application fee' as payment_type");
        $confirmationPayments = $this->selectHistoryColumns(
            $this->applicantPaymentQuery('confirmation_fee_payments', $userId, $sessionId),
            'confirmation_fee_payments',
            'applications.email'
        )->selectRaw("'confirmation' as source, 'Confirmation fee' as payment_type");
        $applicationPayments->unionAll($confirmationPayments);

        if (Schema::hasTable('tuition_payments')) {
            $tuitionPayments = $this->selectHistoryColumns(
                $this->applicantPaymentQuery('tuition_payments', $userId, $sessionId),
                'tuition_payments',
                'tuition_payments.email',
                Schema::hasColumn('tuition_payments', 'paystack_surcharge')
            )->selectRaw("'tuition' as source,
                CASE tuition_payments.instalment WHEN 0 THEN ? WHEN 1 THEN ? ELSE ? END as payment_type",
                array_values(TuitionPayment::PAYMENT_LABELS));
            $applicationPayments->unionAll($tuitionPayments);
        }

        $historyQuery = DB::query()->fromSub($applicationPayments, 'payment_history');

        if ($type) {
            $historyQuery->where('source', $type);
        }
        if ($status) {
            $historyQuery->where('status', $status);
        }

        $request->validate(['search' => 'nullable|string|max:200']);
        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            foreach (preg_split('/\s+/', $search) as $term) {
                $historyQuery->where(function ($query) use ($term) {
                    foreach (['first_name', 'last_name', 'email', 'matric_number', 'reference', 'transaction_id'] as $column) {
                        $query->orWhereRaw('LOWER(' . $column . ') LIKE ?', ['%' . mb_strtolower($term) . '%']);
                    }
                });
            }
        }

        $payments = $historyQuery->orderByDesc('created_at')->orderBy('source')->orderByDesc('payment_id')
            ->paginate(25)->appends($request->only(['type', 'status', 'search']));

        if ($request->ajax()) {
            return response()->json([
                'html' => view('admin.payment-history.results', compact('payments', 'isAdmin'))->render(),
                'total' => $payments->total(),
            ]);
        }

        return view('admin.payment-history.index', compact(
            'payments', 'type', 'status', 'isAdmin', 'viewingSession', 'search'
        ));
    }

    public function receipt(Request $request, string $source, int $id)
    {
        return $this->downloadReceipt($source, $id);
    }

    public function applicantReceipt(Request $request, string $source, int $id)
    {
        $this->authorizeApplicant();

        return $this->downloadReceipt($source, $id, auth()->id());
    }

    private function downloadReceipt(string $source, int $id, ?int $userId = null)
    {

        if ($source === 'application') {
            $payment = Payment::query()
                ->leftJoin('users', 'users.id', '=', 'payments.user_id')
                ->where('payments.id', $id)
                ->where('payments.status', 'success')
                ->selectRaw("payments.*, users.first_name, users.last_name, users.mat_id as matric_number, users.email")
                ->when($userId !== null, function ($query) use ($userId) {
                    $query->where('payments.user_id', $userId);
                })
                ->when($userId === null, function ($query) {
                    app(AcademicSessionService::class)->scope($query, 'users.academic_session_id');
                })
                ->first();
            $paymentType = 'Application fee';
        } elseif (in_array($source, ['confirmation', 'tuition'], true)) {
            $table = $source === 'tuition' ? 'tuition_payments' : 'confirmation_fee_payments';
            abort_if($source === 'tuition' && !Schema::hasTable($table), 404);
            $session = $userId === null ? app(AcademicSessionService::class)->viewing() : null;
            $sessionId = $userId === null ? ($session ? $session->id : 0) : null;
            $email = $source === 'tuition' ? 'tuition_payments.email' : 'applications.email';
            $payment = $this->applicantPaymentQuery($table, $userId, $sessionId)
                ->where($table . '.id', $id)
                ->where($table . '.status', 'success')
                ->selectRaw("$table.*, users.first_name, users.last_name, users.mat_id as matric_number, $email")
                ->first();
            $paymentType = $source === 'tuition'
                ? (TuitionPayment::PAYMENT_LABELS[$payment->instalment ?? null] ?? 'School fees')
                : 'Confirmation fee';
        } else {
            abort(404);
        }

        abort_unless($payment, 404);
        $logoPath = public_path('images/logo-receipt.jpg');
        $logoData = is_file($logoPath)
            ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($logoPath))
            : null;

        return app('dompdf.wrapper')
            ->loadView('admin.payment-history.receipt', compact('payment', 'paymentType', 'logoData'))
            ->setPaper('a6', 'portrait')
            ->download('receipt-' . preg_replace('/[^A-Za-z0-9_-]/', '', $payment->reference) . '.pdf');
    }

    private function authorizeApplicant(): void
    {
        abort_unless(auth()->check() && auth()->user()->user_type === 'user', 403);
    }

    private function selectHistoryColumns(Builder $query, string $table, string $email, bool $includeSurcharge = false): Builder
    {
        $query->select([
            "$table.id as payment_id",
            'users.first_name',
            'users.last_name',
            'users.mat_id as matric_number',
            "$table.created_at",
            $includeSurcharge ? DB::raw("$table.amount + $table.paystack_surcharge as amount") : "$table.amount",
        ]);

        // Legacy tables may have different collations for text columns combined by the UNION.
        $usesMysql = $query->getConnection()->getDriverName() === 'mysql';
        $textColumns = [
            'email' => $email,
            'reference' => "$table.reference",
            'transaction_id' => "$table.transaction_id",
            'currency' => "$table.currency",
            'status' => "$table.status",
        ];
        foreach ($textColumns as $alias => $column) {
            if ($usesMysql) {
                $query->selectRaw("CONVERT($column USING utf8mb4) COLLATE utf8mb4_unicode_ci as $alias");
            } else {
                $query->addSelect("$column as $alias");
            }
        }

        return $query;
    }

    private function applicantPaymentQuery(string $table, ?int $userId, ?int $sessionId)
    {
        $query = DB::table($table)
            ->leftJoin('users', 'users.id', '=', $table . '.user_id')
            ->leftJoin('applications', 'applications.id', '=', $table . '.application_id');

        if ($userId !== null) {
            $query->where($table . '.user_id', $userId);
        } elseif ($sessionId !== null) {
            $query->whereRaw('COALESCE(applications.academic_session_id, users.academic_session_id) = ?', [$sessionId]);
        }

        return $query;
    }
}
