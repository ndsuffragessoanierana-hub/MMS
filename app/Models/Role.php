<?php

// =============================================================================
// ECAR Masina Maria Mpanampy — Models Eloquent Laravel
// Copiez chaque classe dans app/Models/ avec le nom de fichier indiqué
// =============================================================================
// app/Models/Role.php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $fillable = ['nom', 'description', 'systeme'];

    public function users()  { return $this->belongsToMany(User::class); }
    public function menus()  { return $this->belongsToMany(Menu::class)->withPivot('can_write'); }
}