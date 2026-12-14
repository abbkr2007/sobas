<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Application extends Model
{
    protected $fillable = [
        'application_id','academic_session_id','surname','firstname','middlename','phone','email','dob','place_of_birth',
        'gender','state','lga','town','country','foreign_country','home_address','guardian',
        'guardian_address','guardian_phone','application_type','status','photo',
        'schools',
        'first_exam_type','first_exam_year','first_exam_number','first_center_number','first_subjects','first_grades',
        'second_exam_type','second_exam_year','second_exam_number','second_center_number','second_subjects','second_grades'
    ];

    protected $casts = [
        'schools' => 'array',
        'first_subjects' => 'array',
        'first_grades' => 'array',
        'second_subjects' => 'array',
        'second_grades' => 'array',
    ];

    public function academicSession()
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function paidConfirmationFees()
    {
        return $this->hasMany(ConfirmationFeePayment::class)->where('status', 'success');
    }

    public function tuitionPayments()
    {
        return $this->hasMany(TuitionPayment::class);
    }

    public function getProgrammeNameAttribute(): ?string
    {
        return self::programmeLabel($this->application_type);
    }

    public static function programmeLabel(?string $value): ?string
    {
        $name = trim(preg_replace('/[\s_]+/', ' ', (string) $value));

        foreach (config('programmes') as $programme) {
            if (strcasecmp($programme, $name) === 0) {
                return $programme;
            }
        }

        return $name === '' ? null : Str::title($name);
    }
}
