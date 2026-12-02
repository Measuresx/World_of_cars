<?php
require __DIR__.'/includes/bootstrap.php';
// The image is returned as bytes, never executed as code. Hidden/sold photos
// are restricted to the owner, matching the vehicle detail visibility rules.
try {
    $id=filter_var(g('id'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    if(!$id)throw new DomainException('Invalid listing');
    $r=public_listing($id);
    if(!has_photo($r))throw new DomainException('No photo');
    $photo=one('SELECT MimeType,PhotoData FROM site_listing_photo WHERE ListingID=?',[$id]);
    if(!$photo||!in_array($photo['MimeType'],['image/jpeg','image/png','image/webp'],true)||!$photo['PhotoData'])throw new DomainException('No photo');
    header('Content-Type: '.$photo['MimeType']);
    header('Content-Length: '.strlen($photo['PhotoData']));
    echo $photo['PhotoData'];
} catch(Throwable $ex) {
    if(!$ex instanceof DomainException)error_log((string)$ex);
    // Return a non-image error so the browser switches to the labeled fallback.
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Photo unavailable';
}
