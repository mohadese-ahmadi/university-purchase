<?php
declare(strict_types=1);

namespace App\Modules\PurchaseRequest\Validators;

final class PurchaseValidator
{
    public function common(\stdClass $body): array
    {
        $values = (array) $body;
        $errors = [];
        $allowed = ['university_unit_id','item_title','quantity','unit_price','fields'];
        if (array_diff(array_keys($values), $allowed)) {
            $errors['form'] = 'کلید ناشناخته در درخواست وجود دارد.';
        }
        $title = $this->clean($body->item_title ?? null);
        if (!is_string($title) || $title === '' || $this->length($title) > 200) {
            $errors['item_title'] = 'عنوان کالا باید بین ۱ تا ۲۰۰ نویسه باشد.';
        }
        foreach (['university_unit_id' => PHP_INT_MAX, 'quantity' => 4294967295, 'unit_price' => PHP_INT_MAX] as $key => $max) {
            $number = $this->integer($values[$key] ?? null);
            if ($number === null || $number < 1 || $number > $max) {
                $errors[$key] = 'عدد صحیح مثبت در محدوده مجاز وارد کنید.';
            }
            $values[$key] = $number;
        }
        if (property_exists($body, 'fields') && !($body->fields instanceof \stdClass)) {
            $errors['fields'] = 'پاسخ‌ها باید به صورت شیء JSON باشند.';
        }
        if ($errors) {
            throw new InvalidRequest($errors);
        }
        $values['item_title'] = $title;
        $values['fields'] = (array) ($body->fields ?? []);
        return $values;
    }

    public function answers(array $answers, array $definitions): array
    {
        $errors = [];
        $result = [];
        if (array_diff_key($answers, array_column($definitions, null, 'id'))) {
            $errors['fields'] = 'فیلدی به این فرم تعلق ندارد. فرم را دوباره بارگذاری کنید.';
        }
        foreach ($definitions as $def) {
            $id = $def['id'];
            $key = "fields.$id";
            $value = $this->clean($answers[$id] ?? null);
            if ($value === null || $value === '') {
                if ($def['is_required']) {
                    $errors[$key] = $def['label'] . ' الزامی است.';
                }
                continue;
            }

            $rules = json_decode($def['validation_rules'], true, 16, JSON_THROW_ON_ERROR);
            switch ($def['field_type']) {
                case 'text':
                case 'textarea':
                    $max = $rules['max_length'] ?? ($def['field_type'] === 'text' ? 255 : 16000);
                    if (!is_string($value) || $this->length($value) > $max) {
                        $errors[$key] = "متن حداکثر $max نویسه باشد.";
                    }
                    break;
                case 'bool':
                    if (!is_bool($value)) {
                        $errors[$key] = 'بله یا خیر را انتخاب کنید.';
                    } else {
                        $value = (int) $value;
                    }
                    break;
                case 'number':
                    $value = $this->integer($value);
                    if ($value === null || $value < ($rules['min'] ?? PHP_INT_MIN)
                        || $value > ($rules['max'] ?? PHP_INT_MAX)) {
                        $errors[$key] = 'عدد صحیح در محدوده مجاز وارد کنید.';
                    }
                    break;
                case 'date':
                    if (!is_string($value) || !preg_match('/^([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})$/D', $value, $parts)
                        || !checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1])
                        || $value < ($rules['min'] ?? '1000-01-01') || $value > ($rules['max'] ?? '9999-12-31')) {
                        $errors[$key] = 'تاریخ معتبر در محدوده مجاز وارد کنید.';
                    }
                    break;
                default:
                    throw new \LogicException('Unsupported field type');
            }
            $result[$def['column_name']] = $value;
        }
        if ($errors) {
            throw new InvalidRequest($errors);
        }
        return $result;
    }

    private function clean(mixed $value): mixed
    {
        return is_string($value) ? preg_replace('/^\s+|\s+$/u', '', $value) : $value;
    }

    private function length(string $text): int
    {
        return preg_match_all('/./us', $text);
    }

    private function integer(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }
        if (!is_string($value)) {
            return null;
        }
        $value = strtr(trim($value), array_combine(
            preg_split('//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY),
            str_split('01234567890123456789')
        ));
        if (!preg_match('/^-?[0-9]+$/D', $value)) {
            return null;
        }
        $digits = ltrim(ltrim($value, '-'), '0') ?: '0';
        $number = filter_var(($value[0] === '-' ? '-' : '') . $digits, FILTER_VALIDATE_INT);
        return $number === false ? null : $number;
    }
}
