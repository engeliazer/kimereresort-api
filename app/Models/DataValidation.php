<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;

class DataValidation extends Model
{
    use HasFactory;

    public static function validate($data, $rules)
    {
        $validator = Validator::make($data, $rules);

        if ($validator->passes()) {
            return [
                'status' => 1,
                'message' => []
            ];
        } else {

            $formattedMessages = [];
            foreach ($validator->errors()->messages() as $field => $errors) {
                foreach ($errors as $error) {
                    $formattedMessages[] = [
                        'label' => $field,
                        'value' => $error,
                    ];
                }
            }

            return [
                'status' => 0,
                'messages' => $formattedMessages
            ];
        }
    }
}
