<?php

namespace App\Http\Requests\Election;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class VoteRequest extends FormRequest
{
    /**
     * Maximum number of ballots a student can submit in a single request.
     *
     * Currently the schema supports three category types (President, DPM,
     * Faculty Governor); the cap acts as a defensive ceiling against
     * oversized payloads.
     */
    private const MAX_VOTES = 10;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'votes' => ['required', 'array', 'min:1', 'max:'.self::MAX_VOTES],
            'votes.*.category_id' => ['required', 'string', 'uuid', 'distinct', 'exists:election_categories,id'],
            'votes.*.candidate_id' => ['required', 'string', 'uuid', 'exists:candidates,id'],
        ];
    }
}
