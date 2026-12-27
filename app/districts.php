<?php
declare(strict_types=1);

/** All 64 districts of Bangladesh grouped by division. */
function bd_districts(): array
{
    return [
        'Dhaka' => ['Dhaka', 'Gazipur', 'Narayanganj', 'Narsingdi', 'Manikganj', 'Munshiganj', 'Tangail', 'Kishoreganj', 'Faridpur', 'Gopalganj', 'Madaripur', 'Rajbari', 'Shariatpur'],
        'Chattogram' => ['Chattogram', "Cox's Bazar", 'Cumilla', 'Feni', 'Noakhali', 'Lakshmipur', 'Chandpur', 'Brahmanbaria', 'Rangamati', 'Khagrachhari', 'Bandarban'],
        'Sylhet' => ['Sylhet', 'Moulvibazar', 'Habiganj', 'Sunamganj'],
        'Rajshahi' => ['Rajshahi', 'Bogura', 'Pabna', 'Sirajganj', 'Naogaon', 'Natore', 'Chapai Nawabganj', 'Joypurhat'],
        'Khulna' => ['Khulna', 'Jashore', 'Satkhira', 'Bagerhat', 'Kushtia', 'Jhenaidah', 'Magura', 'Narail', 'Chuadanga', 'Meherpur'],
        'Barishal' => ['Barishal', 'Bhola', 'Patuakhali', 'Pirojpur', 'Jhalokathi', 'Barguna'],
        'Rangpur' => ['Rangpur', 'Dinajpur', 'Kurigram', 'Gaibandha', 'Nilphamari', 'Lalmonirhat', 'Thakurgaon', 'Panchagarh'],
        'Mymensingh' => ['Mymensingh', 'Jamalpur', 'Netrokona', 'Sherpur'],
    ];
}

function bd_district_list(): array
{
    $all = [];
    foreach (bd_districts() as $list) {
        foreach ($list as $d) {
            $all[] = $d;
        }
    }
    return $all;
}

/** Inside-Dhaka rate applies only to Dhaka district. Everything else uses the outside rate. */
/** Checkout choice that replaced district/thana. Old orders keep their district name. */
function delivery_area_options(): array
{
    return ['inside' => 'Inside Dhaka', 'outside' => 'Outside Dhaka'];
}

/** Zone for a stored delivery area: "Inside Dhaka"/"Outside Dhaka", or an old district name. */
function delivery_zone_for_area(string $area): string
{
    if ($area === 'Inside Dhaka') {
        return 'inside';
    }
    if ($area === 'Outside Dhaka') {
        return 'outside';
    }
    return delivery_zone_for_district($area);
}

/** "address, area, district" without empty parts (new orders have no thana). */
function address_line(array $o): string
{
    return implode(', ', array_filter([trim((string)($o['address'] ?? '')), trim((string)($o['area'] ?? '')), trim((string)($o['district'] ?? ''))], fn($x) => $x !== ''));
}

function delivery_zone_for_district(string $district): string
{
    return strcasecmp($district, 'Dhaka') === 0 ? 'inside' : 'outside';
}
