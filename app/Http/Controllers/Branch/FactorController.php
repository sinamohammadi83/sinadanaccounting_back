<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Http\Requests\Branch\CreateFactorRequest;
use App\Http\Requests\Branch\UpdateFactorRequest;
use App\Http\Resources\Branch\FactorResource;
use App\Models\Account;
use App\Models\document;
use App\Models\documentRows;
use App\Models\Factor;
use App\Models\Ledger;
use App\Models\Person;
use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

class FactorController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $this->authorize('read-factor');

        return response()->json([
            'factors' => FactorResource::collection(Factor::query()->limit(10)->latest('id')->get())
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

    /**
     * تبدیل تاریخ شمسی به میلادی (الگوریتم دقیق و تست‌شده)
     *
     * @param int $j_y  سال شمسی (مثلاً 1405)
     * @param int $j_m  ماه شمسی (1 تا 12)
     * @param int $j_d  روز شمسی (1 تا 31)
     * @return array  آرایه‌ای شامل [سال میلادی, ماه میلادی, روز میلادی]
     */
    function jalali_to_gregorian($j_y, $j_m, $j_d)
    {
        // تعداد روزهای هر ماه میلادی
        $g_days_in_month = [31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
        // تعداد روزهای هر ماه شمسی
        $j_days_in_month = [31, 31, 31, 31, 31, 31, 30, 30, 30, 30, 30, 29];

        // تبدیل به عدد صحیح (ایمنی)
        $j_y = (int)$j_y;
        $j_m = (int)$j_m;
        $j_d = (int)$j_d;

        // محاسبه تعداد روزهای سپری‌شده از ابتدای سال شمسی
        $j_day_no = 365 * ($j_y - 979) + floor(($j_y - 979) / 33) * 8 + floor(((($j_y - 979) % 33) + 3) / 4);
        for ($i = 0; $i < $j_m - 1; $i++) {
            $j_day_no += $j_days_in_month[$i];
        }
        $j_day_no += $j_d - 1;

        // تبدیل به روز میلادی (بر اساس مبدأ 1600 میلادی)
        $g_day_no = $j_day_no + 79;
        $g_year = 1600 + 400 * floor($g_day_no / 146097);
        $g_day_no = $g_day_no % 146097;

        $leap = true;
        if ($g_day_no >= 36525) {
            $g_day_no--;
            $g_year += 100 * floor($g_day_no / 36524);
            $g_day_no = $g_day_no % 36524;
            if ($g_day_no >= 365) {
                $g_day_no++;
            } else {
                $leap = false;
            }
        }

        $g_year += 4 * floor($g_day_no / 1461);
        $g_day_no %= 1461;
        if ($g_day_no >= 366) {
            $leap = false;
            $g_day_no--;
            $g_year += floor($g_day_no / 365);
            $g_day_no = $g_day_no % 365;
        } else {
            $leap = true;
        }

        // یافتن ماه و روز میلادی
        for ($i = 0; $g_day_no >= $g_days_in_month[$i] + ($i == 1 && $leap ? 1 : 0); $i++) {
            $g_day_no -= $g_days_in_month[$i] + ($i == 1 && $leap ? 1 : 0);
        }
        $g_m = $i + 1;
        $g_d = $g_day_no + 1;

        return [$g_year, $g_m, $g_d];
    }


    public function store(CreateFactorRequest $request)
    {
        $this->authorize('create-factor');
        $date = explode('/',$request->get('date'));
        $due_date = explode('/',$request->get('due_date'));
        $type = $request->get('type');
        $paid_price = $request->get('paid_price');
        $person_account_id = Person::query()->where('id',$request->get('person_id'))->first()->account_id;
        $factor = Factor::query()->create([
            'branch_id' => auth()->user()->staff->branch_id,
            'staff_id' => auth()->user()->staff->id,
            'title' => 'فاکتور ' . Factor::query()->latest()->first()->id + 1,
            'category_id' => $request->get('category_id'),
            'person_id' => $request->get('person_id'),
            'date' => implode('-',$this->jalali_to_gregorian($date[0],$date[1],$date[2])),
            'due_date' => implode('-',$this->jalali_to_gregorian($due_date[0],$due_date[1],$due_date[2])),
            'paid_price' => $request->get('paid_price'),
            'total_price' => 0,
            'type' => $type
        ]);

        $products = $request->get('products');

        $total_price_factor = 0;

        $document = document::query()->create([
            'date' => implode('-',$this->jalali_to_gregorian($date[0],$date[1],$date[2])),
            'branch_id' => auth()->user()->staff->branch_id,
            'staff_id' => auth()->user()->staff->id,
            'factor_id' => $factor->id,
            'title' => 'سند خودکار',
            'type' => $request->get('type'),
            'status' => $request->get('type'),
            'due_date' => implode('-',$this->jalali_to_gregorian($due_date[0],$due_date[1],$due_date[2])),

        ]);

        if ($request->get('payment_type') == 0){
            $debtor_account = Account::query()->where('code',81)->first();
            $creditor_account = Account::query()->where('code',41)->first();
        }

        foreach ($products as $product){
            $productModel = Product::query()->where('id',$product['product_id'])->firstOrFail();
            if($type === 1){
                $productModel->update([
                    'count' =>  $product['count'] + $productModel->count
                ]);

            }else{
                $productModel->update([
                    'count' =>  $productModel->count - $product['count']
                ]);
            }

            $total_price_product = ($product['count'] * $product['unit_price']) + $product['tax'] - $product['discount'];

            $total_price_factor += $total_price_product;

            $productData = [
                'unit' => $product['unit'],
                'count' => $product['count'],
                'unit_price' => $product['unit_price'],
                'discount' => $product['discount'],
                'tax' => $product['tax'],
                'total_price' => $total_price_product,
                'storage_id' => $product['storage_id']
            ];


            $factor->update([
                'total_price' => $total_price_factor
            ]);

            $factor->factorProduct()->attach($product['product_id'],$productData);

            documentRows::query()->create([
                'document_id' => $document->id,
                'account_id' => $creditor_account->id,
                'detail_account_id' => $person_account_id,
                'account_name' => $creditor_account->name,
//                'account_code' => $creditor_account->code,
                'description' => $productModel->name,
                'detailed_code' => random_int(1111,4444),
                'amount' => $total_price_product,
                'direction' => 'debtor',
            ]);
        }



        documentRows::query()->create([
            'account_id' => $debtor_account->id,
            'document_id' => $document->id,
            'account_name' => $debtor_account->name,
            'description' => 'حساب مشتری',
            'detailed_code' => random_int(1111,4444),
            'amount' => $factor->total_price,
            'direction' => 'creditor',
        ]);

        return response()->json([
            'msg' => 'فاکتور با موفقیت افزوده شد'
        ])->setStatusCode(200);

    }

    /**
     * Display the specified resource.
     */
    public function show(Factor $factor)
    {
        $this->authorize('read-factor');

        return response()->json([
            'factor' => new FactorResource($factor)
        ])->setStatusCode(200);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Factor $factor)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateFactorRequest $request, Factor $factor)
    {
        $this->authorize('edit-factor');

        $type = (int) $request->get('type');
        $paid_price = $request->get('paid_price');
        $last_paid_price = $factor->paid_price;

        $factor->update([
            'branch_id' => auth()->user()->staff->branch_id,
            'staff_id' => auth()->user()->staff->id,
            'title' => $request->get('title'),
            'category_id' => $request->get('category_id'),
            'person_id' => $request->get('person_id'),
            'date' => $request->get('date'),
            'due_date' => $request->get('due_date'),
            'paid_price' => $request->get('paid_price'),
            'total_price' => 0,
            'type' => $type
        ]);

        $products = $request->get('products');
        $total_price_factor = 0;
        $syncData = [];

        $productModels = Product::whereIn('id', collect($products)->pluck('product_id'))
            ->get()
            ->keyBy('id');

        foreach ($products as $product){
            $lastCount = $factor->factorProduct()->where('product_id',$product['product_id'])->first();

            $productModel = $productModels[$product['product_id']];
            if($type === 1){
                if($product['count'] != $lastCount->pivot->count){
                    $productModel->increment('count', $product['count']);
                }
            } else {
                if($product['count'] != $lastCount->pivot->count) {
                    if ($productModel->count < $product['count']) {
                        throw new \Exception('موجودی کافی نیست');
                    }
                    $productModel->decrement('count', $product['count']);
                }
            }

            $total_price_product = ($product['count'] * $product['unit_price'])
                + $product['tax'] - $product['discount'];

            $total_price_factor += $total_price_product;

            $syncData[$product['product_id']] = [
                'unit' => $product['unit'],
                'storage_id' => $product['storage_id'],
                'count' => $product['count'],
                'unit_price' => $product['unit_price'],
                'discount' => $product['discount'],
                'tax' => $product['tax'],
                'total_price' => $total_price_product,
            ];
        }


        $factor->update([
            'total_price' => $total_price_factor
        ]);

        $factor->factorProduct()->sync($syncData);
        return response()->json([
            'msg' => 'فاکتور با موفقیت ویرایش شد'
        ])->setStatusCode(200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Factor $factor)
    {
        $this->authorize('delete-factor');

        $factor->factorProduct()->detach();

        $factor->document()->delete();

        $factor->delete();

        return response()->json([
            'msg' => 'فاکتور با موفقیت حذف شد'
        ])->setStatusCode(200);
    }

    public function getStorages()
    {
        return response()->json([
            'storages' => auth()->user()->staff->branch->storages
        ])->setStatusCode(200);
    }
}
