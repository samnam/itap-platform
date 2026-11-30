<?php
namespace App\Exports;

use App\Models\Department;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\Exportable;

class DepartmentsExport implements FromQuery, WithHeadings
{
    use Exportable;

    protected $companyId;

    public function __construct($companyId)
    {
        $this->companyId = $companyId;
    }

    public function query()
    {
        return Department::query()->where('company_id', $this->companyId);
    }

    public function headings(): array
    {
        return [
            'ID',
            'Company ID',
            'Name',
            'Description',
            'Members Count',
            'Created At',
            'Updated At',
        ];
    }
}