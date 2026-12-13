<?php

namespace Thinker\JobModule\Http\Controllers\Api;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Thinker\JobModule\Services\ApplicationCsvExporter;
use Thinker\JobModule\Services\ApplicationDocumentStore;
use Thinker\JobModule\Services\DocumentZipExporter;

/** Every download is authorised per request: admin or the listing's owner. */
class DocumentController extends Controller
{
    public function show(Request $request, int|string $application, int|string $document, ApplicationDocumentStore $store): Response
    {
        $model = $this->application($application);
        $this->authorize('downloadDocuments', $model);
        $doc = $model->documents()->whereKey($document)->firstOrFail();

        return $store->response($doc, $request->boolean('inline'));
    }

    public function applicationZip(int|string $application, DocumentZipExporter $zip): Response
    {
        $model = $this->application($application);
        $this->authorize('downloadDocuments', $model);

        return $zip->forApplication($model->load('documents'));
    }

    public function listingZip(int|string $listing, DocumentZipExporter $zip): Response
    {
        $model = $this->listing($listing);
        $this->authorize('viewApplications', $model);

        return $zip->forListing($model);
    }

    public function csv(int|string $listing, ApplicationCsvExporter $csv): Response
    {
        $model = $this->listing($listing);
        $this->authorize('viewApplications', $model);

        return $csv->download($model);
    }
}
