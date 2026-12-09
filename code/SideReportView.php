<?php

namespace SilverStripe\Reports;

use ArrayAccess;
use SilverStripe\Core\Convert;
use SilverStripe\ORM\FieldType\DBField;
use SilverStripe\Model\ModelData;

/**
 * Renderer for showing SideReports in CMSMain
 */
class SideReportView extends ModelData
{
    protected $controller;
    protected $report;
    protected $parameters;

    public function __construct($controller, $report)
    {
        $this->controller = $controller;
        $this->report = $report;
        parent::__construct();
    }

    public function group()
    {
        return _t('SilverStripe\\Reports\\SideReport.OtherGroupTitle', "Other");
    }

    public function sort()
    {
        return 0;
    }

    public function setParameters($parameters)
    {
        $this->parameters = $parameters;
    }

    public function forTemplate(): string
    {
        $records = $this->report->records($this->parameters);
        $columns = $this->report->columns();

        if ($records && $records->Count()) {
            $result = "<ul class=\"" . static::class . "\">\n";

            foreach ($records as $record) {
                $result .= "<li>\n";
                foreach ($columns as $source => $info) {
                    if (is_string($info)) {
                        $info = array('title' => $info);
                    }
                    $result .= $this->formatValue($record, $source, $info);
                }
                $result .= "\n</li>\n";
            }
            $result .= "</ul>\n";
        } else {
            $result = "<p class=\"message notice\">" .
                _t(
                    'SilverStripe\\Reports\\SideReport.REPEMPTY',
                    'The {title} report is empty.',
                    array('title' => $this->report->title())
                )
                . "</p>";
        }
        return $result;
    }

    protected function formatValue($record, $source, $info)
    {
        // Cast value
        if (!empty($info['casting'])) {
            $val = DBField::create_field($info['casting'], $record->source)->forTemplate();
        } else {
            $val = Convert::raw2xml($record->$source);
        }

        // Formatting, a la TableListField
        if (!empty($info['formatting'])) {
            $val = $this->interpolateFormat($info['formatting'], $val, $record);
        }

        $prefix = empty($info['newline']) ? "" : "<br>";


        $classClause = "";
        if (isset($info['title'])) {
            $cssClass = preg_replace('/[^A-Za-z0-9]+/', '', $info['title'] ?? '');
            $classClause = "class=\"$cssClass\"";
        }

        if (isset($info['link']) && $info['link']) {
            $link = ($info['link'] === true && $record->hasMethod('getCMSEditLink'))
                ? $record->getCMSEditLink()
                : $info['link'];
            return $prefix . "<a $classClause href=\"$link\">$val</a>";
        } else {
            return $prefix . "<span $classClause>$val</span>";
        }
    }

    /**
     * Replaces $value and $FieldName in a format string without evaluating it as PHP.
     */
    private function interpolateFormat(string $format, mixed $value, mixed $record): string
    {
        $name = '[A-Za-z_\x80-\xff][A-Za-z0-9_\x80-\xff]*';
        $step = '->(' . $name . ')(\(\))?|\[(?:\'([^\'\\\\]*)\'|(-?[0-9]+))\]';
        $chain = '(?:->' . $name . '(?:\(\))?|\[(?:\'[^\'\\\\]*\'|-?[0-9]+)\])*';
        $pattern = '/\\\\([nrtvef\\\\$"]|[0-7]{1,3}|x[0-9A-Fa-f]{1,2})|(\\\\\{)|\{\$(' . $name . ')(' . $chain
            . ')\}|\$(' . $name . ')/';
        $callback = function (array $matches) use ($value, $record, $step): string {
            if ($matches[1] !== null) {
                return $matches[1] === 'e' ? "\e" : stripcslashes('\\' . $matches[1]);
            }
            if ($matches[2] !== null) {
                return $matches[2];
            }
            $field = $matches[3] ?? $matches[5];
            $result = $field === 'value' ? $value : $record->$field;
            preg_match_all('/' . $step . '/', $matches[4] ?? '', $steps, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);
            foreach ($steps as $part) {
                if ($part[1] !== null) {
                    $member = $part[1];
                    if (!is_object($result)) {
                        $result = null;
                    } elseif ($part[2] !== null) {
                        $result = $result->$member();
                    } else {
                        $result = $result->$member;
                    }
                } else {
                    $key = $part[4] !== null ? (int) $part[4] : $part[3];
                    $isArray = is_array($result) || $result instanceof ArrayAccess;
                    $result = $isArray ? ($result[$key] ?? null) : null;
                }
            }
            return (string) $result;
        };
        return preg_replace_callback($pattern, $callback, $format, flags: PREG_UNMATCHED_AS_NULL);
    }
}
