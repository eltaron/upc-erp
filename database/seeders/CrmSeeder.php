<?php

namespace Database\Seeders;

use App\Models\User;
use Database\Seeders\Concerns\ReadsSeedData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * REAL CRM data imported from "upc erp/data/*.xlsx":
 *  - Customer List → 57 companies / 1,371 contacts
 *  - قائمة العملاء المتوقعة → 949 leads (status derived from the sheet notes)
 * Bulk inserts in chunks for speed.
 */
class CrmSeeder extends Seeder
{
    use ReadsSeedData;

    public function run(): void
    {
        $crm = $this->data('crm');

        // Sprint 25 idempotency: the source rows have no unique natural
        // key (duplicate name+phone contacts/leads are real), so the
        // import runs once — if the full dataset is already present,
        // re-seeding is a no-op instead of duplicating 2,377 rows.
        if (DB::table('crm_companies')->count() >= count($crm['crmCompanies'])
            && DB::table('crm_contacts')->count() >= count($crm['crmContacts'])
            && DB::table('crm_leads')->count() >= count($crm['crmLeads'])) {
            return;
        }
        $now = now();
        $owner = User::where('email', 'sales@ultra-progress.com')->value('id');

        $companyIds = [];
        foreach ($crm['crmCompanies'] as $co) {
            $companyIds[$co['id']] = DB::table('crm_companies')->insertGetId([
                'name' => $co['name'], 'website' => $co['website'] ?: null, 'industry' => $co['industry'],
                'city' => $co['city'], 'status' => $co['status'], 'source' => $co['source'],
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        collect($crm['crmContacts'])->chunk(500)->each(fn ($chunk) => DB::table('crm_contacts')->insert(
            $chunk->map(fn ($c) => [
                'crm_company_id' => $companyIds[$c['companyId']] ?? null, 'name' => $c['name'], 'job_title' => $c['title'] ?: null,
                'phone' => $c['phone'] ?: null, 'email' => $c['email'] ?: null, 'location' => $c['location'] ?: null,
                'website' => $c['website'] ?: null, 'created_at' => $now, 'updated_at' => $now,
            ])->values()->all()
        ));

        collect($crm['crmLeads'])->chunk(500)->each(fn ($chunk) => DB::table('crm_leads')->insert(
            $chunk->map(fn ($l) => [
                'name' => $l['name'], 'category' => $l['category'] ?: null, 'phone' => $l['phone'] ?: null,
                'notes' => $l['notes'] ?: null, 'list' => $l['list'], 'status' => $l['status'], 'source' => $l['source'],
                'owner_id' => $owner, 'created_at' => $now, 'updated_at' => $now,
            ])->values()->all()
        ));
    }
}
