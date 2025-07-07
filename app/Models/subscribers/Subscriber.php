<?php

namespace App\Models\subscribers;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subscriber extends Model
{
    use HasFactory;
    public mixed $name;
    public mixed $email;
    public mixed $phone;
    public mixed $contact_person_name;
    public mixed $contact_person_phone;
    public mixed $contact_person_email;
    public mixed $created_by;
    public mixed $updated_by;
    protected $primaryKey = 'id';
    protected $fillable = [
        'name',
        'email',
        'phone',
        'contact_person_name',
        'contact_person_phone',
        'contact_person_email',
        'created_by',
        'updated_by',
    ];
}
