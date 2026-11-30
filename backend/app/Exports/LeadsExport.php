<?php

namespace App\Exports;

use App\Models\Lead;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class LeadsExport implements FromCollection, WithHeadings, WithMapping
{
    protected $cardId;

    public function __construct($cardId)
    {
        $this->cardId = $cardId;
    }

    /**
     * Fetch the collection of leads for the specific card.
     */
    public function collection()
    {
        return Lead::where('card_id', $this->cardId)->get();
    }

    /**
     * Define the Excel column headings.
     */
    public function headings(): array
    {
        return [
            'Name',
            'Email',
            'Phone',
            'Connected With',
            'Connected Email',
            'Date Added',
        ];
    }

    /**
     * Map each row's data.
     */
    public function map($lead): array
    {
        return [
            self::cell($lead->name),
            self::cell($lead->email),
            self::cell($lead->phone),
            self::cell($lead->connected_with),
            self::cell($lead->connected_email),
            $lead->created_at->format('Y-m-d H:i'),
        ];
    }

    /**
     * Lead fields are typed by visitors. Text starting with = + - @ (or tab/CR) would be run
     * as a spreadsheet formula, so it's prefixed with an apostrophe to stay plain text.
     */
    public static function cell(?string $value): ?string
    {
        if ($value !== null && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
