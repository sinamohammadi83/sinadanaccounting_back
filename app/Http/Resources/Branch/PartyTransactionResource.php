<?php

namespace App\Http\Resources\Branch;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Morilog\Jalali\Jalalian;

class PartyTransactionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function jalali_to_gregorian($j_y, $j_m, $j_d)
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


    public function toArray(Request $request): array
    {
        $debtor_amount = 0;
        $creditor_amount = 0;
        $total_amount = 0;

        foreach ($this->account->documentRows as $documentRow){
            if($documentRow->direction == 'debtor'){
                $debtor_amount += $documentRow->amount;
            }else if('creditor'){
                $creditor_amount += $documentRow->amount;
            }
        }

        foreach ($this->account->documentRows->pluck('amount') as $amount){
            $total_amount += $amount;
        }

        $date = explode('-',$this->lastDateTransaction());

        $balance_amount = $debtor_amount - $creditor_amount;

        $nature_account = '';
        if($balance_amount > 0){
            $nature_account = 'بدهکار';
        }elseif ($balance_amount < 0){
            $nature_account = 'بستانکار';
        }else{
            $nature_account = 'بی حساب';
        }

        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'last_date' => $this->jalali_to_gregorian($date[0],$date[1],$date[2]),//implode('/',),
            'total_amount' => $balance_amount,
            'nature_account' => $nature_account,
        ];
    }
}
