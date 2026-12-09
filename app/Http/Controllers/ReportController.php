<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Payment;
use App\Support\Hospital;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function show(Request $request)
    {
        $filters = $request->validate([
            'from' => 'nullable|date_format:Y-m-d|required_with:to', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from|required_with:from',
            'report' => 'nullable|in:registrations,appointments,doctors,departments,revenue,outstanding,payments',
            'format' => 'nullable|in:csv',
        ]);
        $today = today()->toImmutable();
        $from = $filters['from'] ?? $today->subDays(30)->toDateString();
        $to = $filters['to'] ?? $today->toDateString();
        $range = [$from.' 00:00:00', $to.' 23:59:59'];
        $report = $filters['report'] ?? 'appointments';
        [$columns, $rows] = match ($report) {
            'registrations' => [['Date', 'Registrations'], Patient::whereBetween('created_at', $range)
                ->selectRaw('DATE(created_at) AS day, COUNT(*) AS total')->groupByRaw('DATE(created_at)')->orderBy('day')->get()->map(fn ($row) => [$row->day, $row->total])],
            'appointments' => [['Status', 'Appointments'], Appointment::whereBetween('starts_at', $range)
                ->selectRaw('status, COUNT(*) AS total')->groupBy('status')->orderBy('status')->get()->map(fn ($row) => [$row->status, $row->total])],
            'doctors' => [['Doctor', 'Appointments completed'], Doctor::with('user')->withCount(['appointments as completed' => fn ($query) => $query->whereBetween('starts_at', $range)->where('status', 'completed')])->orderByDesc('completed')->get()
                ->map(fn ($row) => [$row->user->name, $row->completed])],

            'departments' => [['Department', 'Appointments', 'Active doctors'], Department::withCount([
                'appointments' => fn ($query) => $query->whereBetween('starts_at', $range),
                'doctors as active_doctors_count' => fn ($query) => $query->whereHas('user', fn ($user) => $user->where('active', true)),
            ])->orderBy('name')->get()->map(fn ($row) => [$row->name, $row->appointments_count, $row->active_doctors_count])],
            'revenue' => [['Date', 'Verified NGN'], Payment::where('status', 'verified')->whereBetween('verified_at', $range)
                ->selectRaw('DATE(verified_at) AS day, SUM(amount_minor) AS total')->groupByRaw('DATE(verified_at)')->orderBy('day')->get()
                ->map(fn ($row) => [$row->day, Hospital::money((int) $row->total)])],
            'outstanding' => [['Invoice', 'Outstanding NGN', 'Due date'], Invoice::whereBetween('created_at', $range)
                ->whereColumn('total_minor', '>', 'paid_minor')->orderBy('due_date')->get()
                ->map(fn ($row) => [$row->number, Hospital::money($row->total_minor - $row->paid_minor), $row->due_date])],
            'payments' => [['Reference', 'Amount NGN', 'Method', 'Verified at'], Payment::where('status', 'verified')->whereBetween('verified_at', $range)
                ->latest('verified_at')->get()->map(fn ($row) => [$row->reference, Hospital::money($row->amount_minor), $row->provider, $row->verified_at?->toDateTimeString()])],
        };
        if (($filters['format'] ?? null) === 'csv') {
            return response()->streamDownload(function () use ($columns, $rows) {
                $stream = fopen('php://output', 'wb');
                fputcsv($stream, $columns, escape: '');
                foreach ($rows as $row) {
                    fputcsv($stream, array_map(fn ($cell) => is_string($cell) && preg_match('/^[\s]*[=+@-]/', $cell) ? "'".$cell : $cell, $row), escape: '');
                }
                fclose($stream);
            }, $report.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return view('admin.report', compact('rows', 'columns', 'from', 'to', 'report'));
    }
}
