<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Http\Requests\Branch\PersonRequest;
use App\Http\Resources\Branch\PersonResource;
use App\Models\Account;
use App\Models\Person;
use Illuminate\Http\Request;

class PersonController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $this->authorize('read-person');

        return response()->json([
            'persons' => auth()->user()->staff->branch->persons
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
    public function store(PersonRequest $request)
    {
        $this->authorize('create-person');

        $given_account_person = Account::query()->where('id',4)->first();

        $detail_account_person = Account::query()->where('type','neutral')->latest()->first();


        $account = Account::query()->create([
            'branch_id' => auth()->user()->staff->branch_id,
            'name' => $request->get('community'),
            'type' => 'neutral',
            'code' => $detail_account_person ? $detail_account_person->code . '1' : $given_account_person->code . '001'
        ]);

        $request["branch_id"] = auth()->user()->staff->branch_id;
        $request["account_id"] = $account->id;

        Person::query()->create($request->toArray());

        return response()->json([
            'msg' => 'شخص با موفقیت ایجاد شد'
        ],201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Person $person)
    {
        $this->authorize('read-person');

        return response()->json([
            'person' => $person
        ],200);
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
    public function update(PersonRequest $request,Person $person)
    {
        $this->authorize('edit-person');

        $person->update($request->toArray());

        return response()->json([
            'msg' => 'شخص با موفقیت ویرایش شد'
        ],200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Person $person)
    {
        $this->authorize('delete-person');

        $person->delete();

        return response()->json([
            'msg' => 'شخص با موفقیت حذف شد'
        ],200);
    }

    public function search(Request $request){

        $this->authorize('read-person');

        $q = $request->get('q');
        $request->validate([
            'q' => ['min:1','max:30','string']
        ]);
        $q = addcslashes($q, '%_\\');

        $limit = $request->get('limit') ?? 10;
        $persons = Person::query()->where('first_name','like',"%$q%")
            ->orWhere('last_name','like',"%$q%")
            ->limit($limit)
            ->get();

        return response()->json([
            'persons' => new PersonResource($persons)
        ])->setStatusCode(200);
    }
}
