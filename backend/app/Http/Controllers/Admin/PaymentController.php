<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $paymentService)
    {
    }

    public function index()
    {
        $payments = $this->paymentService->all();
        $tenants = $this->paymentService->tenantsForForm();

        return view('admin.payments.index', compact('payments', 'tenants'));
    }

    public function store(Request $request)
    {
        $data = $this->paymentService->validated($request->all());
        $this->paymentService->create($data);

        return redirect()
            ->route('admin.payments.index')
            ->with('success', 'Payment recorded successfully.');
    }

    public function update(Request $request, Payment $payment)
    {
        $data = $this->paymentService->validated($request->all());
        $this->paymentService->update($payment, $data);

        return redirect()
            ->route('admin.payments.index')
            ->with('success', 'Payment updated successfully.');
    }

    public function destroy(Payment $payment)
    {
        $this->paymentService->destroy($payment);

        return redirect()
            ->route('admin.payments.index')
            ->with('success', 'Payment deleted successfully.');
    }
}
