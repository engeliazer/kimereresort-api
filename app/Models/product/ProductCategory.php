<?php

namespace App\Models\product;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ProductCategory extends Model
{
    use HasFactory;
    protected $primaryKey = 'id';
    protected $fillable = [
        'name',
        'status',
        'business_type',
        'image',
        'store_id',
        'created_by',
        'updated_by',
    ];

    public static function saveImage($image,$imageName,$group): ?string
    {

        if ($image == null) {
            return null;
        }
// Save image into storage/app/public/images/categories from base64 string from the request
        list($extension, $image) = explode(';', $image);
        list(, $image) = explode(',', $image);
        $image = str_replace(' ', '+', $image);

// Generate a unique filename based on the current timestamp and dynamic extension
        $extension = explode('/', $extension)[1];
        $imageName = $imageName . '.' . $extension;

        Storage::put('public/images/'.$group.'/' . $imageName, base64_decode($image));

        // Get the link of the saved image
        return url('/') . '/api/images/categories/' . $imageName;

    }
}
