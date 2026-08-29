<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// Wrapped in an immediately-invoked closure so $auction_id (set per iteration
// below) is function-scoped rather than file-global when it's picked up by
// the included card partial, which shares this closure's local scope.
( function ( $auction_ids ) {
?>
<div class="gsads-gallery">
    <?php foreach ( $auction_ids as $auction_id ) : ?>
        <?php include GSADS_PATH . 'views/auction-gallery-card.php'; ?>
    <?php endforeach; ?>
</div>
<?php
} )( $auction_ids );
