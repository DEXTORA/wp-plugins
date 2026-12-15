<?php
/**
 * Invoice template (spec §7.5). Fixed Ukrainian text (I18N.md §2).
 *
 * Rules (SR-B2B-09): every value is escaped with esc_html() or esc_attr() in a text node or an
 * attribute; no user HTML; no remote resource; no @font-face; images only from the render folder.
 *
 * Variables: $data (Dextora\B2B\Invoice\InvoiceData), $images (array: qr, logo, signature paths).
 *
 * @package Dextora\B2B
 */

use Dextora\B2B\Invoice\AmountInWords;
use Dextora\B2B\Invoice\InvoiceData;
use Dextora\B2B\Invoice\Money;

defined( 'ABSPATH' ) || exit;

/**
 * Variables from PdfRenderer::include_template().
 *
 * @var InvoiceData           $data
 * @var array<string, string> $images
 */
?>
<!DOCTYPE html>
<html lang="uk">
<head>
<meta charset="utf-8">
<title><?php echo esc_html( 'Рахунок на оплату № ' . $data->number ); ?></title>
<style>
	body { font-family: "DejaVu Sans", sans-serif; font-size: 9pt; color: #111; }
	h1 { font-size: 13pt; margin: 8pt 0; }
	table { width: 100%; border-collapse: collapse; }
	.details td { padding: 2pt 4pt; vertical-align: top; }
	.details td.label { width: 24%; color: #444; }
	.items th, .items td { border: 0.5pt solid #555; padding: 3pt 4pt; }
	.items th { background: #eee; }
	.num { text-align: right; white-space: nowrap; }
	.totals td { padding: 2pt 4pt; }
	.words { margin-top: 6pt; font-weight: bold; }
	.qr { margin-top: 10pt; }
	.qr td { vertical-align: top; }
	.muted { color: #555; }
	.footer { margin-top: 18pt; font-size: 7pt; color: #777; }
</style>
</head>
<body>
<?php if ( '' !== $images['logo'] ) : ?>
	<img src="<?php echo esc_attr( $images['logo'] ); ?>" alt="" style="max-height: 50pt; max-width: 180pt;">
<?php endif; ?>

<h1><?php echo esc_html( 'Рахунок на оплату № ' . $data->number . ' від ' . InvoiceData::display_date( $data->date ) ); ?></h1>

<table class="details">
	<tr>
		<td class="label">Постачальник</td>
		<td>
			<strong><?php echo esc_html( $data->supplier['name'] ); ?></strong><br>
			<?php echo esc_html( ( 10 === strlen( $data->supplier['code'] ) ? 'РНОКПП ' : 'ЄДРПОУ ' ) . $data->supplier['code'] ); ?><br>
			<?php echo esc_html( 'IBAN ' . $data->supplier['iban'] . ( '' !== $data->supplier['bank'] ? ', ' . $data->supplier['bank'] : '' ) ); ?><br>
			<?php if ( '' !== $data->supplier['address'] ) : ?>
				<?php echo esc_html( $data->supplier['address'] ); ?><br>
			<?php endif; ?>
			<?php echo esc_html( $data->vat_payer ? 'Платник ПДВ, ІПН ' . $data->supplier['vat_number'] : 'Не є платником ПДВ' ); ?><br>
			<?php if ( '' !== $data->supplier['phone'] ) : ?>
				<?php echo esc_html( 'Тел. ' . $data->supplier['phone'] ); ?>
			<?php endif; ?>
			<?php if ( '' !== $data->supplier['email'] ) : ?>
				<?php echo esc_html( ' E-mail: ' . $data->supplier['email'] ); ?>
			<?php endif; ?>
		</td>
	</tr>
	<tr>
		<td class="label">Покупець</td>
		<td>
			<strong><?php echo esc_html( $data->buyer['name'] ); ?></strong><br>
			<?php if ( '' !== $data->buyer['code'] ) : ?>
				<?php echo esc_html( ( 10 === strlen( $data->buyer['code'] ) ? 'РНОКПП ' : 'ЄДРПОУ ' ) . $data->buyer['code'] ); ?><br>
			<?php endif; ?>
			<?php if ( '' !== $data->buyer['vat_number'] ) : ?>
				<?php echo esc_html( 'ІПН ' . $data->buyer['vat_number'] ); ?><br>
			<?php endif; ?>
			<?php if ( '' !== $data->buyer['address'] ) : ?>
				<?php echo esc_html( $data->buyer['address'] ); ?><br>
			<?php endif; ?>
			<?php if ( '' !== $data->buyer['phone'] ) : ?>
				<?php echo esc_html( 'Тел. ' . $data->buyer['phone'] ); ?>
			<?php endif; ?>
		</td>
	</tr>
</table>

<table class="items" style="margin-top: 8pt;">
	<thead>
		<tr>
			<th>№</th>
			<th>Найменування</th>
			<th>Од.</th>
			<th>Кількість</th>
			<th>Ціна, грн</th>
			<th>Сума, грн</th>
		</tr>
	</thead>
	<tbody>
	<?php foreach ( $data->lines as $dextora_index => $dextora_line ) : ?>
		<tr>
			<td class="num"><?php echo esc_html( (string) ( $dextora_index + 1 ) ); ?></td>
			<td><?php echo esc_html( $dextora_line['name'] ); ?></td>
			<td><?php echo esc_html( $dextora_line['unit'] ); ?></td>
			<td class="num"><?php echo esc_html( $dextora_line['qty'] ); ?></td>
			<td class="num"><?php echo esc_html( Money::format( $dextora_line['price'] ) ); ?></td>
			<td class="num"><?php echo esc_html( Money::format( $dextora_line['sum'] ) ); ?></td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>

<table class="totals" style="margin-top: 4pt;">
	<tr>
		<td class="num" style="width: 80%;">Разом до сплати, грн:</td>
		<td class="num"><strong><?php echo esc_html( Money::format( $data->total ) ); ?></strong></td>
	</tr>
	<tr>
		<td class="num"><?php echo esc_html( $data->vat_payer ? 'У тому числі ПДВ, грн:' : 'ПДВ:' ); ?></td>
		<td class="num"><?php echo esc_html( $data->vat_payer ? Money::format( $data->vat ) : 'Без ПДВ' ); ?></td>
	</tr>
</table>

<p class="words"><?php echo esc_html( 'Всього до сплати: ' . AmountInWords::uah( $data->total ) ); ?></p>
<p><?php echo esc_html( 'Призначення платежу: ' . $data->purpose ); ?></p>
<p><?php echo esc_html( 'Рахунок дійсний до ' . InvoiceData::display_date( $data->valid_until ) ); ?></p>

<?php if ( '' !== $images['qr'] ) : ?>
	<table class="qr">
		<tr>
			<td style="width: 130pt;"><img src="<?php echo esc_attr( $images['qr'] ); ?>" alt="" style="width: 120pt; height: 120pt;"></td>
			<td>
				<strong>Скануйте для оплати</strong><br>
				<span class="muted">QR-код платежу за стандартом НБУ. Дані в QR-коді збігаються з реквізитами цього рахунку.</span>
			</td>
		</tr>
	</table>
<?php endif; ?>

<table style="margin-top: 16pt;">
	<tr>
		<td style="width: 60%;"><?php echo esc_html( 'Виписав(ла): ' . ( '' !== $data->signatory ? $data->signatory : '____________________' ) ); ?></td>
		<td>
			<?php if ( '' !== $images['signature'] ) : ?>
				<img src="<?php echo esc_attr( $images['signature'] ); ?>" alt="" style="max-height: 60pt; max-width: 150pt;">
			<?php endif; ?>
		</td>
	</tr>
</table>

<?php if ( $data->credit ) : ?>
	<p class="footer">Made with DEXTORA</p>
<?php endif; ?>
</body>
</html>
