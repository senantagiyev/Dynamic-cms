<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Attribute;
use App\Models\ProductAttribute;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function index(Request $request)
    {
        $lang = $request->get('lang', 'az');
        $filters = $request->get('filters');
        $filterData = $filters ? json_decode($filters, true) : [];

        return response()->json([
            'filters'  => $this->buildFilters($lang),
            'products' => $this->buildProducts($filterData, $lang),
        ]);
    }
private function buildFilters(string $lang)
{
    return Attribute::where('is_filterable', true)
        ->orderBy('id')
        ->get()
        ->map(function ($attr) use ($lang) {
            $label = $attr->code; 
            if (is_array($attr->label)) {
                $label = $attr->label[$lang] ?? $attr->label['az'] ?? $attr->code;
            } elseif (is_string($attr->label)) {
                $label = $attr->label;
            }

            $data = [
                'code'  => $attr->code,
                'label' => $label,
                'type'  => $attr->type,
            ];

            if ($attr->type === 'checkbox') {
                $data['options'] = ProductAttribute::where('attribute_id', $attr->id)
                    ->whereNotNull('value_text')
                    ->get()
                    ->map(function ($pa) use ($lang) {
                        if (is_array($pa->value_text)) {
                            return $pa->value_text[$lang] ?? $pa->value_text['az'] ?? null;
                        }
                        return $pa->value_text;
                    })
                    ->filter()
                    ->unique()
                    ->values();
            }

            if ($attr->type === 'range') {
                $data['min'] = (float) ProductAttribute::where('attribute_id', $attr->id)->min('value_number') ?? 0;
                $data['max'] = (float) ProductAttribute::where('attribute_id', $attr->id)->max('value_number') ?? 1000;
            }

            return $data;
        })
        ->values();
}
    private function buildProducts(array $filters, string $lang)
    {
        $query = Product::query()->with(['attributes']);

        foreach ($filters as $code => $value) {
            $attribute = Attribute::where('code', $code)->first();
            
            if (!$attribute) {
                continue;
            }

            if ($attribute->type === 'checkbox' && is_array($value) && count($value) > 0) {
                $query->whereHas('attributes', function ($q) use ($attribute, $value, $lang) {
                    $q->where('attribute_id', $attribute->id)
                      ->where(function ($subQuery) use ($value, $lang) {
                          foreach ($value as $val) {
                              $subQuery->orWhereJsonContains("value_text->$lang", $val)
                                       ->orWhereJsonContains("value_text->az", $val);
                          }
                      });
                });
            }

            if ($attribute->type === 'range' && isset($value['min']) && isset($value['max'])) {
                $query->whereHas('attributes', function ($q) use ($attribute, $value) {
                    $q->where('attribute_id', $attribute->id)
                      ->whereBetween('value_number', [(float)$value['min'], (float)$value['max']]);
                });
            }
        }

        return $query->get()->map(function ($p) use ($lang) {
            return [
                'id'    => $p->id,
                'name'  => $p->name[$lang] ?? $p->name['az'] ?? 'Məhsul',
                'price' => number_format($p->price, 2, '.', ''),
                'image' => $p->image ?? 'https://via.placeholder.com/200x180?text=Məhsul',
            ];
        })->values();
    }
}