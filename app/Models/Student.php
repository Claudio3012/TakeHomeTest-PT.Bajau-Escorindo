<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use HasFactory;

    protected $fillable = ['nisn', 'nama', 'kelas', 'jenis_kelamin', 'tanggal_lahir', 'alamat', 'no_hp'];

    protected function casts(): array
    {
        return ['tanggal_lahir' => 'date'];
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }
}
