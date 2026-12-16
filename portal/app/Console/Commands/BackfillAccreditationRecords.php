<?php

namespace App\Console\Commands;

use App\Models\AccreditationRecord;
use App\Support\PractitionerCard;
use Illuminate\Console\Command;

/**
 * Fill empty details on accreditation records (name, accreditation number, photo, etc.)
 * from the application they were issued for. Records created before the card data was
 * carried across show a blank Digital ID; this repairs them. Only empty columns are filled.
 */
class BackfillAccreditationRecords extends Command
{
    protected $signature = 'accreditation:backfill-records {--dry-run : Show what would change without saving}';

    protected $description = 'Fill missing name, accreditation number and photo on accreditation records from their application';

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');
        $changed = 0;
        $checked = 0;

        AccreditationRecord::with('application')->orderBy('id')->chunkById(100, function ($records) use ($dry, &$changed, &$checked) {
            foreach ($records as $record) {
                $checked++;
                $updates = [];

                if (blank($record->accreditation_number) && filled($record->certificate_no)) {
                    $taken = AccreditationRecord::where('accreditation_number', $record->certificate_no)->where('id', '!=', $record->id)->exists();
                    if (!$taken) {
                        $updates['accreditation_number'] = $record->certificate_no;
                    }
                }

                if ($record->application) {
                    foreach (PractitionerCard::recordAttributes($record->application) as $column => $value) {
                        if (blank($record->{$column})) {
                            $updates[$column] = $value;
                        }
                    }
                }

                if (blank($record->accreditation_year) && $record->issued_at) {
                    $updates['accreditation_year'] = (int) $record->issued_at->format('Y');
                }

                if (!$updates) {
                    continue;
                }

                $changed++;
                $this->line(($dry ? '[dry-run] ' : '') . "record #{$record->id}: " . implode(', ', array_keys($updates)));
                if (!$dry) {
                    $record->forceFill($updates)->save();
                }
            }
        });

        $this->info(($dry ? 'Would update ' : 'Updated ') . "{$changed} of {$checked} record(s).");

        return self::SUCCESS;
    }
}
