<?php

use App\Models\Loan;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    // loans/banks/investors/microfinance_institutes have no migrations in
    // this repo (they were created directly in deployed DBs), so build the
    // minimal schema the controller validates against.
    Schema::dropIfExists('loans');
    Schema::dropIfExists('banks');
    Schema::dropIfExists('investors');
    Schema::dropIfExists('microfinance_institutes');

    Schema::create('loans', function (Blueprint $table) {
        $table->id();
        $table->string('loan_category')->nullable();
        $table->string('loan_sub_type')->nullable();
        $table->unsignedBigInteger('bank_id')->nullable();
        $table->unsignedBigInteger('nbfi_id')->nullable();
        $table->unsignedBigInteger('investor_id')->nullable();
        $table->decimal('loan_amount', 15, 2)->nullable();
        $table->decimal('interest_rate', 5, 2)->nullable();
        $table->date('start_date')->nullable();
        $table->date('end_date')->nullable();
        $table->tinyInteger('status')->nullable()->default(1);
        $table->timestamps();
    });

    Schema::create('banks', function (Blueprint $table) {
        $table->id();
        $table->timestamps();
    });

    Schema::create('investors', function (Blueprint $table) {
        $table->id();
        $table->timestamps();
    });

    Schema::create('microfinance_institutes', function (Blueprint $table) {
        $table->id();
        $table->timestamps();
    });

    DB::table('banks')->insert(['id' => 1]);
    DB::table('investors')->insert(['id' => 1]);

    $user = new User;
    $user->id = 1;
    $user->email_verified_at = now();
    $this->actingAs($user);
});

it('stores a personal loan with a null loan_sub_type (1048 regression)', function () {
    $this->from('/loan')->post(route('loan.store'), [
        'loan_category' => 'personal',
        'loan_sub_type' => '',
        'bank_id' => '',
        'nbfi_id' => '',
        'investor_id' => 1,
        'loan_amount' => 100000,
        'interest_rate' => '', // no interest input for personal loans in the UI
        'start_date' => '2026-11-09',
        'end_date' => '2026-11-30',
        'status' => 1,
    ])->assertSessionHasNoErrors();

    $loan = Loan::firstOrFail();
    expect($loan->loan_category)->toBe('personal')
        ->and($loan->loan_sub_type)->toBeNull()
        ->and($loan->investor_id)->toBe(1)
        ->and((float) $loan->loan_amount)->toBe(100000.0)
        ->and((float) $loan->interest_rate)->toBe(0.0);
});

it('requires loan_sub_type for institutional loans', function () {
    $this->from('/loan')->post(route('loan.store'), [
        'loan_category' => 'institutional',
        'loan_sub_type' => '',
        'loan_amount' => 50000,
        'start_date' => '2026-11-09',
        'end_date' => '2026-11-30',
        'status' => 1,
    ])->assertSessionHasErrors('loan_sub_type');

    expect(Loan::count())->toBe(0);
});

it('stores an institutional bank loan and clears the other sources', function () {
    $this->from('/loan')->post(route('loan.store'), [
        'loan_category' => 'institutional',
        'loan_sub_type' => 'bank',
        'bank_id' => 1,
        'nbfi_id' => '',
        'investor_id' => '',
        'loan_amount' => 50000,
        'interest_rate' => 5,
        'start_date' => '2026-11-09',
        'end_date' => '2026-11-30',
        'status' => 1,
    ])->assertSessionHasNoErrors();

    $loan = Loan::firstOrFail();
    expect($loan->loan_sub_type)->toBe('bank')
        ->and($loan->bank_id)->toBe(1)
        ->and($loan->nbfi_id)->toBeNull()
        ->and($loan->investor_id)->toBeNull();
});
