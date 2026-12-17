<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\document;
use App\Models\documentRows;
use App\Models\Ledger;
use Illuminate\Http\Request;

class LedgerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return response()->json([
            'ledgers' => Ledger::query()->orderByDesc('id')->get()
        ])->setStatusCode(200);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $ledger=Ledger::query()->create([
            'person_id' => $request->get('person_id'),
            'bank_id' => $request->get('bank_id'),
            'type' => $request->get('type'),
            'amount' => $request->get('amount'),
            'description' => $request->get('description'),
        ]);

        $document = document::query()->create([
            'date' => now()->format('Y-m-d'),
            'branch_id' => auth()->user()->staff->branch_id,
            'staff_id' => auth()->user()->staff->id,
            'title' => '('.$ledger->id.')'."سند دریافت ",
            'type' => $request->get('type'),
            'status' => $request->get('type'),
            'due_date' => now()->format('Y-m-d'),

        ]);

        if ($request->get('type') == 1){
            $creditor_account = Account::query()->where('code',81)->first();
//            $debtor_account = Account::query()->where('code',41)->first();
            documentRows::query()->create([
                'document_id' => $document->id,
                'account_id' => $ledger->person->account_id,
                'detail_account_id' =>  $ledger->person->account_id,
                'account_name' => $creditor_account->name,
//                'account_code' => $creditor_account->code,
                'description' => 'دریافت وجه',
                'detailed_code' => random_int(1111,4444),
                'amount' => $request->get('amount'),
                'direction' => 'creditor',
            ]);
        }else{
            $creditor_account = Account::query()->where('code',81)->first();
//            $debtor_account = Account::query()->where('code',41)->first();
            documentRows::query()->create([
                'document_id' => $document->id,
                'account_id' => $ledger->person->account_id,
                'detail_account_id' =>  $ledger->person->account_id,
                'account_name' => $creditor_account->name,
//                'account_code' => $creditor_account->code,
                'description' => 'برداشت وجه',
                'detailed_code' => random_int(1111,4444),
                'amount' => $request->get('amount'),
                'direction' => 'debtor',
            ]);
        }


        return response()->json([
            'msg' => "عملیات با موفقیت ایجاد شد"
        ],201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Ledger $ledger)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Ledger $ledger)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Ledger $ledger)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Ledger $ledger)
    {
        //
    }
}
