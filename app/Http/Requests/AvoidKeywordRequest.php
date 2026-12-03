<?php

namespace App\Http\Requests;

use App\Models\Keyword;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AvoidKeywordRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            /** @var Keyword $keyword */
            $keyword = $this->route('keyword');
            $otherAvoided = $this->user()->avoidedKeywords()->whereKeyNot($keyword->id)->count();

            if ($otherAvoided >= User::MAX_AVOIDED_KEYWORDS) {
                $validator->errors()->add('keyword', 'You can avoid up to '.User::MAX_AVOIDED_KEYWORDS.' tags.');
            }
        }];
    }
}
