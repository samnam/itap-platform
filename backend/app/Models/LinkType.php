<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LinkType extends Model
{
    use HasFactory;

    protected $table = 'link_types'; 

    protected $fillable = [
        'display', 
        'category', 
        'click', 
        'icon', 
        'base_url', 
        'input_type', 
        'order', 
        'is_active'
    ];
    // public function getIconUrlAttribute()
    // {
    //     return asset($this->icon);
    // }

    protected $appends = ['icon_url'];

    public function getIconUrlAttribute()
    {
        if (empty($this->icon)) {
            return null;
        }
        
        return asset($this->icon);
    }
    
}