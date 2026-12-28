<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Session; 
use Carbon\Carbon;

//Traits:
use App\Traits\LocaleTrait;

class CrmAccountResource extends JsonResource{
    /**
     * 1. Array cuentas.
     */

    use LocaleTrait;

    /**
     * 1. Array cuentas.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array{
        $locale = LocaleTrait::languages(session('locale', app()->getLocale()));

        return [
            'id' => $this->id,
            'can_delete' => $request->user()->can('delete', $this->resource),
            'name' => $this->name,
            'tradename' => $this->tradename,
            'owner' => $this->user_name.' '.$this->surname,
            'logo' => $this->logo,
            'logo_url' => $this->logo? \Storage::url('companies/'.$this->logo): null,
            'nif' => $this->nif,
            'status' => $this->status,
            'created_by' => new UserResource($this->createdBy),
            'updated_by' => new UserResource($this->updatedBy),
            'deleted_at' => $this->deleted_at,
            'created_at' => Carbon::parse($this->created_at)->format($locale[4]),
            'updated_at' => Carbon::parse($this->updated_at)->format($locale[4])
        ];
    }
}
