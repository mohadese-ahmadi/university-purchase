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
            $fields[$name] = [$this->title($row->label ?? null), $type, (int)$required, $i+1];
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
        foreach ($fields as $name => [$label, $type, $required, $order]) {
            [$sqlType, $rules] = self::TYPES[$type];
            $definitions[] = compact('name', 'label', 'type', 'required', 'order', 'sqlType', 'rules');
        }
        $id = $this->schema->provision($code, $title, $table, $definitions);
        return compact('id', 'code', 'title');
    }
}
