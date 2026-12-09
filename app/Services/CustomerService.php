<?php

namespace App\Services;

use App\Models\Customer;
use App\Support\SequenceGenerator;
use Illuminate\Support\Facades\DB;

class CustomerService
{
    public function __construct(protected SequenceGenerator $sequences) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Customer
    {
        return DB::transaction(fn (): Customer => Customer::query()->create([
            ...$data,
            'customer_code' => $this->sequences->customerCode(),
        ]));
    }
}
