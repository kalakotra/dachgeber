<?php

declare(strict_types=1);

namespace App\Forms;

use App\Membership\HostFeature;
use App\Membership\HostInput;
use App\Membership\HouseholdPerson;
use App\Support\Countries;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Security\SecurityToken;

/** Values, errors and options of the member form for the templates (application and „Mein Eintrag“). */
trait HostFormView
{
    /** @var array<string,mixed> */
    protected array $formValues = [];

    /** @var array<string,string> */
    protected array $formErrors = [];

    /** One field for the include FormField.ss. */
    public function Field(string $name): ArrayData
    {
        [$label, $type, $autocomplete, $required, $max, $hint] = HostInput::FIELDS[$name];
        $value = (string) ($this->formValues[$name] ?? '');
        $options = ArrayList::create();
        if ($type === 'select') {
            $list = $name === 'Country' ? Countries::options() : ['' => 'keine Angabe', 'Frau' => 'Frau', 'Herr' => 'Herr', 'Familie' => 'Familie'];
            foreach ($list as $key => $text) {
                $options->push(ArrayData::create(['Value' => $key, 'Text' => $text, 'Selected' => (string) $key === $value]));
            }
        }

        return ArrayData::create([
            'Name' => $name, 'Label' => $label, 'Type' => $type, 'Autocomplete' => $autocomplete, 'Required' => $required, 'Max' => $max,
            'Hint' => $hint, 'Value' => $value, 'Error' => $this->formErrors[$name] ?? '', 'Options' => $options,
            'IsSelect' => $type === 'select', 'IsArea' => $type === 'textarea', 'IsNumber' => $type === 'number',
            'Described' => trim(($hint !== '' ? $name . '-hint ' : '') . (isset($this->formErrors[$name]) ? $name . '-error' : '')),
        ]);
    }

    public function FieldError(string $name): string
    {
        return $this->formErrors[$name] ?? '';
    }

    /** @return ArrayList<ArrayData> all errors with the field they belong to */
    public function getErrorList(): ArrayList
    {
        $list = ArrayList::create();
        foreach ($this->formErrors as $name => $message) {
            $list->push(ArrayData::create(['Name' => $name, 'Message' => $message, 'Link' => $this->getRequest()->getURL() . '#' . $name]));
        }

        return $list;
    }

    /** @return ArrayList<ArrayData> */
    public function getFeatureOptions(): ArrayList
    {
        $chosen = (array) ($this->formValues['Features'] ?? []);
        $list = ArrayList::create();
        foreach (HostFeature::options() as $code => $label) {
            $list->push(ArrayData::create(['Code' => $code, 'Label' => $label, 'Checked' => in_array($code, $chosen, true)]));
        }

        return $list;
    }

    /** @return ArrayList<ArrayData> always all rows, so the form works without JavaScript */
    public function getPersonRows(): ArrayList
    {
        $persons = array_values((array) ($this->formValues['Persons'] ?? []));
        $list = ArrayList::create();
        for ($i = 0; $i < HouseholdPerson::MAX_PER_HOST; $i++) {
            $list->push(ArrayData::create([
                'Index' => $i, 'No' => $i + 1, 'FirstName' => $persons[$i]['FirstName'] ?? '', 'Surname' => $persons[$i]['Surname'] ?? '',
            ]));
        }

        return $list;
    }

    public function getHasPersons(): bool
    {
        return !empty($this->formValues['Persons']) || isset($this->formErrors['Persons']);
    }

    public function Chosen(string $name, string $value): bool
    {
        return (string) ($this->formValues[$name] ?? '') === $value;
    }

    public function getTokenField(): ArrayData
    {
        $token = SecurityToken::inst();

        return ArrayData::create(['Name' => $token->getName(), 'Value' => $token->getValue()]);
    }

    protected function requireToken(HTTPRequest $request): void
    {
        if (!SecurityToken::inst()->checkRequest($request)) {
            $this->httpError(400, 'Ihre Sitzung ist abgelaufen. Bitte laden Sie die Seite neu.');
        }
    }

    protected function input(HTTPRequest $request, string $name): string
    {
        $value = $request->postVar($name);

        return is_string($value) ? trim($value) : '';
    }
}
