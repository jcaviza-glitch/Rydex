<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\LicenceStatus;
use App\Exceptions\BusinessRuleException;
use App\Http\Requests\CustomerRequest;
use App\Models\Customer;
use App\Services\CustomerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function __construct(private readonly CustomerService $customers) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Customer::class);

        $filters = $request->only(['q', 'licence']);

        return view('customers.index', [
            'customers' => Customer::filter($filters)->paginate(20)->withQueryString(),
            'filters' => $filters,
            'licenceStatuses' => LicenceStatus::options(),
        ]);
    }

    /**
     * Type-ahead for the booking form: the ten best matches by name, mobile or licence.
     */
    public function search(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Customer::class);

        $term = $request->string('q')->trim()->toString();

        $customers = $term === ''
            ? collect()
            : Customer::filter(['q' => $term])->limit(10)->get();

        return response()->json(['data' => $customers->map->toPickerArray()->values()]);
    }

    public function create(): View
    {
        Gate::authorize('create', Customer::class);

        return view('customers.create', ['customer' => new Customer]);
    }

    public function store(CustomerRequest $request): RedirectResponse
    {
        $customer = $this->customers->create($request->validated());

        return redirect()->route('customers.show', $customer)
            ->with('success', "{$customer->full_name} added.");
    }

    public function show(Customer $customer): View
    {
        Gate::authorize('view', $customer);

        return view('customers.show', [
            'customer' => $customer,
            'bookings' => $customer->reservations()->with('motorcycle')->latest('start_date')->limit(10)->get(),
            'bookingCount' => $customer->reservations()->count(),
        ]);
    }

    public function edit(Customer $customer): View
    {
        Gate::authorize('update', $customer);

        return view('customers.edit', ['customer' => $customer]);
    }

    public function update(CustomerRequest $request, Customer $customer): RedirectResponse
    {
        $this->customers->update($customer, $request->validated());

        return redirect()->route('customers.show', $customer)
            ->with('success', 'Changes saved.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        Gate::authorize('delete', $customer);

        try {
            $this->customers->delete($customer);
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('customers.index')
            ->with('success', "{$customer->full_name} was deleted.");
    }
}
