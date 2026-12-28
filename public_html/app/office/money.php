<?= welcome('Money', 'How ' . date('F') . ' is going, and where you stand. All totals are in ' . base_cur() . '.', act('?p=expenses&a=new', 'wallet', 'Add spending', 'money') . act('?p=incomes&a=new', 'trending-up', 'Add income', 'money') . act('?p=debts_owed&a=new', 'hand-coins', 'Someone owes me', 'plan')) ?>
<?= money_tiles() ?>
<div class="dash">
<?= card('Income and spending, 12 months', cash_chart(12), 'w8', '?p=incomes', 'Income') ?>
<?= card('Where money went this month', split_chart(spend_split(date('Y-m-01'), date('Y-m-t'))), 'w4', '?p=expenses', 'Spending') ?>
<?= card('Spending, last 30 days', spend_chart(30), 'w8', '?p=expenses', 'Spending') ?>
<?= card('Spending limits', limit_list(), 'w4', '?p=limits', 'Edit') ?>
<?= card('Owed to me', debt_list('owed', 8), 'w4', '?p=debts_owed') ?>
<?= card('Debts I owe', debt_list('owe', 8), 'w4', '?p=debts_owe') ?>
<?= card('Savings targets', savings_list(8), 'w4', '?p=savings') ?>
</div>
