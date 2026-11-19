<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /** What work a technician/supervisor does: PPM visits, breakdown & repair call-outs, or both. */
    /** Team colour code (Rev 8): the bar shown before a person's name. */
    public const ROLE_COLORS = [
        'Manager'    => '#5B4BC4',
        'Engineer'   => '#2E6BD8',
        'Supervisor' => '#E8890C',
        'Technician' => '#0E9F9A',
    ];

    /** Technician work categories (Rev 9). A technician can do one, two or all three. PPM needs a fixed route. */
    public const WORK_CATEGORIES = ['ppm' => 'PPM', 'breakdown' => 'Breakdown', 'repair' => 'Repair'];

    protected $fillable = [
        'name',
        'employee_id',
        'address',
        'telephone',
        'age',
        'gender',
        'dob',
        'email',
        'contact_no',
        'email_verified_at',
        'password',
        'remember_token',
        'created_at',
        'updated_at',
        'image_path',
        'active',
        'deleted',
        'type',
        'country_code',
        'enrolment_number',
        'supervisor_id',
        'engineer_id',
        'shift_id',
        'work_category',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    /** e.g. ['ppm', 'breakdown'] — empty for non-technicians or when not set. */
    public function workCategories(): array
    {
        return array_values(array_intersect(array_keys(self::WORK_CATEGORIES), explode(',', (string) $this->work_category)));
    }

    public function doesWork(string $category): bool
    {
        // a technician with nothing set is treated as doing everything (older records)
        $cats = $this->workCategories();

        return $cats === [] || in_array($category, $cats, true);
    }

    /** Technicians who do this kind of work (or have no category set). */
    public function scopeDoingWork($query, string $category)
    {
        return $query->where(fn ($q) => $q->whereNull('work_category')->orWhere('work_category', '')
            ->orWhereRaw('FIND_IN_SET(?, work_category)', [$category]));
    }

    public static function normalizeWorkCategories($value): ?string
    {
        $picked = array_values(array_intersect(array_keys(self::WORK_CATEGORIES), (array) $value));

        return $picked ? implode(',', $picked) : null;
    }

    public function engineer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'engineer_id');
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function supervisors(): HasMany
    {
        return $this->hasMany(User::class, 'engineer_id');
    }

    public function technicians(): HasMany
    {
        return $this->hasMany(User::class, 'supervisor_id');
    }

    public function assignableTechnicians()
    {
        return match ($this->type) {
            'Supervisor' => $this->technicians(),
            'Engineer'   => User::where('type', 'Technician')
                ->whereIn('supervisor_id', $this->supervisors()->pluck('id')),
            default      => User::where('type', 'Technician'),
        };
    }

    public function routes(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Route::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }
}