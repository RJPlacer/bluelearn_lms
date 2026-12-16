<?php

function bl_activity_deadline(mixed $raw): ?string
{
    if ($raw==='') return null;
    if (!is_string($raw) || !preg_match('/^([0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2})(?::([0-9]{2}))?$/D',$raw,$parts)) {
        throw new DomainException('Enter a valid deadline.');
    }
    $value = $parts[1].':'.($parts[2]??'00');
    $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s',$value,new DateTimeZone('UTC'));
    if (!$date || $date->format('Y-m-d\TH:i:s')!==$value || (int)$date->format('Y')<1000) {
        throw new DomainException('Enter a valid deadline.');
    }
    return $date->format('Y-m-d H:i:s');
}

function bl_activity_minutes(mixed $raw): ?int
{
    if ($raw==='') return null;
    if ((!is_string($raw) && !is_int($raw)) || !preg_match('/^[1-9][0-9]{0,3}$/D',(string)$raw) || (int)$raw>1440) {
        throw new DomainException('Enter a duration from 1 to 1,440 minutes.');
    }
    return (int)$raw;
}
