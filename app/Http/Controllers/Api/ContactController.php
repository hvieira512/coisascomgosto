<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ContactRequest;
use App\Http\Resources\ContactResource;
use App\Models\Contact;

/**
 * The shop's own details. One record, so no id in the URL. The public pages
 * read it server-side, so even the GET is guarded.
 */
class ContactController extends Controller
{
    public function show(): ContactResource
    {
        return new ContactResource(Contact::shop() ?? abort(404, 'Contact details have not been set up.'));
    }

    /** Replace them. Every field is optional, and omitting one clears it. */
    public function update(ContactRequest $request): ContactResource
    {
        // An upsert, so the row exists even if the schema's seed was skipped.
        Contact::updateOrCreate(['id' => 1], $request->replacement());

        return new ContactResource(Contact::shop());
    }
}
