<?php
declare(strict_types=1);

namespace App\Modules\UniversityUnit\Services;

use InvalidArgumentException;
use App\Modules\UniversityUnit\Repositories\UnitSchemaRepository;

final class CreateUnit
{
    // SQL types come exclusively from this list.
    private const TYPES = [
        'text' => ['VARCHAR(255)', ['max_length'=>255]],
        'textarea' => ['TEXT', ['max_length'=>2000]],
        'date' => ['DATE', []],
        'number' => ['BIGINT', []],
        'bool' => ['BOOLEAN', []],
    ];

    public function __construct(private readonly UnitSchemaRepository $schema) {}

    private function title(mixed $value): string
    {
        $text = is_string($value) ? preg_replace('/^\s+|\s+$/u', '', $value) : '';
        if ($text === '' || preg_match_all('/./us', $text) > 150) {
            throw new InvalidArgumentException('عنوان واحد و هر فیلد باید بین ۱ تا ۱۵۰ نویسه باشد.');
        }
        return $text;
    }

    private function rules(string $type, mixed $input): array
    {
        if (!$input instanceof \stdClass) {
            throw new InvalidArgumentException('قواعد اعتبارسنجی باید یک شیء باشند.');
        }
        $rules = (array) $input;
        $defaults = self::TYPES[$type][1];
        $keys = match ($type) {
            'number', 'date' => ['min', 'max'],
            'text', 'textarea' => ['max_length'],
            default => [],
        };
        if (array_diff(array_keys($rules), $keys)) {
            throw new InvalidArgumentException('این محدودیت با نوع فیلد سازگار نیست.');
        }
        foreach ($rules as $key => $value) {
            if ($key === 'max_length') {
                if (!is_int($value) || $value < 1 || $value > $defaults['max_length']) {
                    throw new InvalidArgumentException('حداکثر طول متن معتبر نیست.');
                }
            } elseif ($type === 'number') {
                if (!is_int($value) || abs($value) > 9007199254740991) {
                    throw new InvalidArgumentException('حد عددی باید عدد صحیح در محدوده امن جاوااسکریپت باشد.');
                }
            } elseif (!is_string($value)
                || !preg_match('/^([1-9][0-9]{3})-(\d{2})-(\d{2})$/D', $value, $parts)
                || !checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1])) {
                throw new InvalidArgumentException('تاریخ حداقل یا حداکثر معتبر نیست.');
            }
        }
        if (isset($rules['min'], $rules['max']) && $rules['min'] > $rules['max']) {
            throw new InvalidArgumentException('حداقل نمی‌تواند بیشتر از حداکثر باشد.');
        }
        return $rules + $defaults;
    }

    private function fields(mixed $rows): array
    {
        if (!is_array($rows) || count($rows) > 30) {
            throw new InvalidArgumentException('برای هر واحد حداکثر ۳۰ فیلد تعریف کنید.');
        }
        $fields = [];
        foreach ($rows as $i => $row) {
            $name = $row->name ?? null;
            $type = $row->type ?? null;
            $required = $row->required ?? null;
            if (!is_string($name) || !preg_match('/^[a-z][a-z0-9_]{0,63}$/D', $name)
                || in_array($name, ['request_id','university_unit_id'], true) || isset($fields[$name])) {
                throw new InvalidArgumentException('نام فنی فیلد شماره '.($i+1).' نامعتبر، رزروشده یا تکراری است.');
            }
            if (!is_string($type) || !isset(self::TYPES[$type]) || !is_bool($required)) {
                throw new InvalidArgumentException('نوع یا وضعیت الزامی بودن فیلد معتبر نیست.');
            }
            $rules = $this->rules($type, property_exists($row, 'validation_rules')
                ? $row->validation_rules : new \stdClass());
            $fields[$name] = [$this->title($row->label ?? null), $type, (int)$required, $i+1, $rules];
        }
        return $fields;
    }

    public function create(\stdClass $body): array
    {
        $title = $this->title($body->title ?? null);
        $code = $body->code ?? null;
        if (!is_string($code) || !preg_match('/^[a-z]{3}$/D', $code)) {
            throw new InvalidArgumentException('کد واحد باید سه حرف کوچک انگلیسی باشد.');
        }
        $fields = $this->fields($body->fields ?? []);
        $table = 'unit_details_'.$code;
        $definitions = [];
        foreach ($fields as $name => [$label, $type, $required, $order, $rules]) {
            $sqlType = self::TYPES[$type][0];
            $definitions[] = compact('name', 'label', 'type', 'required', 'order', 'sqlType', 'rules');
        }
        $id = $this->schema->provision($code, $title, $table, $definitions);
        return compact('id', 'code', 'title');
    }
}
