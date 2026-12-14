<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Employee;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    // protected $fillable = [
    //     'name',
    //     'email',
    //     'password',
    // ];

    protected $guarded = ['id'];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function companies()
    {
        return $this->belongsToMany(Company::class);
    }

    public function lastActiveCompany()
    {
        return $this->belongsTo(Company::class, 'last_active_company_id');
    }

    /**
     * Use users.name as the display name in the email To header.
     */
    public function routeNotificationForMail($notification): array|string
    {
        $email = trim((string) $this->email);
        $name = trim((string) $this->name);

        if ($email === '') {
            return '';
        }

        return $name !== '' ? [$email => $name] : $email;
    }

    /**
     * Get the projects that belong to the user.
     */
    public function projects()
    {
        return $this->belongsToMany(Project::class, 'user_project');
    }

    /**
     * Get the departments that belong to the user.
     */
    public function departments()
    {
        return $this->belongsToMany(Department::class, 'user_department');
    }

    public function approval_stages()
    {
        return $this->hasMany(ApprovalStage::class, 'approver_id', 'id');
    }

    /**
     * Get the active administration for this user
     */
    public function administration()
    {
        return $this->hasOneThrough(
            \App\Models\Administration::class,
            \App\Models\Employee::class,
            'id', // Foreign key on employees table
            'employee_id', // Foreign key on administrations table
            'employee_id', // Local key on users table
            'id' // Local key on employees table
        )->where('administrations.is_active', 1);
    }

    /**
     * Get administration ID accessor for compatibility
     */
    public function getAdministrationIdAttribute()
    {
        return $this->administration?->id;
    }
}
