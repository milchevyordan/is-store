<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreAttributeRequest;
use App\Http\Requests\UpdateAttributeRequest;
use App\Models\Attribute;
use App\Services\AttributeService;
use App\Services\ChangeLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class AttributeController extends Controller
{
    public AttributeService $service;

    public function __construct()
    {
        $this->service = new AttributeService();
    }

    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        return Inertia::render('attributes/Index', [
            'dataTable'         => $this->service->getIndexMethodDatatable(),
            'changeLogsLimited' => ChangeLogService::getChangeLogsLimited(Attribute::class),
            'changeLogs'        => Inertia::lazy(fn () => ChangeLogService::getChangeLogsDataTable(Attribute::class)),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        return Inertia::render('attributes/Create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param StoreAttributeRequest $request
     */
    public function store(StoreAttributeRequest $request): RedirectResponse
    {
        DB::beginTransaction();

        try {
            $this->service->createAttribute($request->validated());

            DB::commit();

            return redirect()->route('admin.attributes.edit', ['attribute' => $this->service->getAttribute()->id])->with('success', 'Record successfully created.');
        } catch (Throwable $th) {
            DB::rollBack();

            Log::error($th->getMessage(), ['exception' => $th]);

            return redirect()->back()->withErrors(['Error creating record.']);
        }
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param Attribute $attribute
     */
    public function edit(Attribute $attribute): Response
    {
        $attribute->load(['changeLogsLimited', 'creator', 'values:id,attribute_id,value,position']);

        return Inertia::render('attributes/Edit', [
            'attribute'  => $attribute,
            'changeLogs' => Inertia::lazy(fn () => ChangeLogService::getChangeLogsDataTable($attribute)),
        ]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param UpdateAttributeRequest $request
     * @param Attribute              $attribute
     */
    public function update(UpdateAttributeRequest $request, Attribute $attribute): RedirectResponse
    {
        DB::beginTransaction();

        try {
            $this->service->setAttribute($attribute)->updateAttribute($request->validated());

            DB::commit();

            return redirect()->back()->with('success', 'Record successfully updated.');
        } catch (Throwable $th) {
            DB::rollBack();

            Log::error($th->getMessage(), ['exception' => $th]);

            return redirect()->back()->withErrors(['Error updating record.']);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param Attribute $attribute
     */
    public function destroy(Attribute $attribute): RedirectResponse
    {
        if ($this->service->setAttribute($attribute)->isInUse()) {
            return redirect()->back()->withErrors(['This attribute is used by product variants and cannot be deleted.']);
        }

        try {
            $attribute->delete();

            return redirect()->back()->with('success', 'The record has been successfully deleted.');
        } catch (Throwable $th) {
            Log::error($th->getMessage(), ['exception' => $th]);

            return redirect()->back()->withErrors(['Error deleting record.']);
        }
    }
}
