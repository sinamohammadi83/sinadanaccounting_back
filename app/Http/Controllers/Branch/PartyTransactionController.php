<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Http\Resources\Branch\PartyTransactionResource;
use App\Http\Resources\Branch\PersonResource;
use App\Models\Person;
use Illuminate\Http\Request;

class PartyTransactionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {

        return response()->json([
            'persons' =>  PartyTransactionResource::collection(auth()->user()->staff->branch->persons)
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
        //
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $person = Person::query()->findOrFail($id);
        return response()->json([
            'person' => new PersonResource($person),
            'transactions' => $person->account->documentRows()->orderByDesc('id')->get()
        ])->setStatusCode(200);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
