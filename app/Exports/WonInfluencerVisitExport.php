<?php

namespace App\Exports;

use App\Models\InfluencerVisit;
use App\Models\ProductType;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class WonInfluencerVisitExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    protected $fromDate;
    protected $toDate;
    protected $employeeIds;
    protected $row = 1;

    public function __construct($fromDate, $toDate, $employeeIds)
    {
        $this->fromDate = $fromDate;
        $this->toDate = $toDate;
        $this->employeeIds = $employeeIds;
    }

    public function collection()
    {
        $fromDate=$this->fromDate;
        $toDate=$this->toDate;
        $visits = InfluencerVisit::with([
                'district',
                'order.dealer',
                'order.paymentTerm',
                'followUps',
                'order.orderItems',
                'createdBy'
            ])
            // ->whereDate('updated_at', '>=', $this->fromDate)
            // ->whereDate('updated_at', '<=', $this->toDate)
             ->where(function ($q) use ($fromDate, $toDate) {
                $q->whereBetween('created_at', [$fromDate, $toDate])
                ->orWhereBetween('updated_at', [$fromDate, $toDate]);
            })
            ->whereIn('created_by', $this->employeeIds)
            ->where('status', 'Won')
            ->whereNotNull('phone')
            ->get();

        // One record per phone, using MAX(won_volume)
        return $visits
            ->groupBy('phone')
            ->map(function ($group) {
                return $group->sortByDesc('won_volume')->first();
            })
            ->sortByDesc('created_at')
            ->values();
    }

    public function headings(): array
    {
        return [
            'S.No',
            'Date',
            'Time',
            'Influencer Name',
            'Phone',
            'Place',
            'Influencer Type',
            'Visit Type',
            'Purpose',
            'District',
            'Lead Type',
            'Current Project',
            'Upcoming Project',
            'Steel Used',
            'Total Deal Volume',
            'Status',
            'Follow Up Date',
            'Follow Up Reason',
            'Dealer (Won)',
            'Payment Terms',
            'Product Details',
            'Won Quantity',
            'Balance Quantity',
            'Total Order Amount',
            'Created By',
            'Updated Date',
            'Updated Time',
        ];
    }

    public function map($visit): array
    {
        $order = $visit->order;

        $productSummary = '';
        $totalOrderedQty = 0;
        $totalOrderAmount = 0;

        if ($order && $order->orderItems) {

            $productSummary = $order->orderItems->map(
                function ($item) use (&$totalOrderedQty, &$totalOrderAmount) {

                    return collect($item->product_details)->map(
                        function ($detail) use (&$totalOrderedQty, &$totalOrderAmount) {

                            $typeName = ProductType::where(
                                'id',
                                $detail['product_type_id'] ?? 0
                            )->value('type_name') ?? 'N/A';

                            $qty = $detail['quantity'] ?? 0;
                            $rate = $detail['rate'] ?? 0;
                            $amt = $qty * $rate;

                            $totalOrderedQty += $qty;
                            $totalOrderAmount += $amt;

                            return "{$typeName} (Qty: {$qty}, Amount: {$amt}, Rate: {$rate})";
                        }
                    )->implode(' | ');

                }
            )->implode(' || ');
        }

        $balanceQty = $visit->total_deal_volume - $totalOrderedQty;

        return [
            $this->row++,
            optional($visit->created_at)->format('Y-m-d'),
            optional($visit->created_at)->format('H:i:s'),

            $visit->influencer_name,
            $visit->phone,
            $visit->place,
            $visit->influencer_type,
            $visit->visit_type,
            $visit->purpose,

            optional($visit->district)->name,
            $visit->lead_type,
            $visit->current_project,
            $visit->upcoming_project,

            is_array($visit->steel_used)
                ? implode(', ', $visit->steel_used)
                : '',

            $visit->total_deal_volume,
            $visit->status,

            optional($visit->follow_up_date)->format('Y-m-d'),
            optional($visit->followUps->first())->reason,

            optional(optional($order)->dealer)->dealer_name,
            optional(optional($order)->paymentTerm)->name,

            $productSummary,

            $visit->won_volume,
            $balanceQty,
            $totalOrderAmount,

            optional($visit->createdBy)->name ?? '',

            optional($visit->updated_at)->format('Y-m-d'),
            optional($visit->updated_at)->format('H:i:s'),
        ];
    }
}
