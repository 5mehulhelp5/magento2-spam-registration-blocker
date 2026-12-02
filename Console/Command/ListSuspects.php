<?php
declare(strict_types=1);

namespace Mconnect\SpamRegistrationBlocker\Console\Command;

use Magento\Framework\App\ResourceConnection;
use Mconnect\SpamRegistrationBlocker\Model\DomainList;
use Mconnect\SpamRegistrationBlocker\Model\Guard;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Read-only report: recent customers with a disposable email domain or a link in the name, and no orders.
 * Nothing is changed or deleted.
 */
class ListSuspects extends Command
{
    private const OPTION_DAYS = 'days';

    /** @var ResourceConnection */
    private $resource;

    /** @var DomainList */
    private $domainList;

    /** @var Guard */
    private $guard;

    public function __construct(ResourceConnection $resource, DomainList $domainList, Guard $guard)
    {
        $this->resource = $resource;
        $this->domainList = $domainList;
        $this->guard = $guard;
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('mconnect:spam:list')
            ->setDescription(
                'List customers created in the last N days with a disposable email domain or a link in the name, '
                . 'and no orders. Read only.'
            )
            ->addOption(self::OPTION_DAYS, null, InputOption::VALUE_REQUIRED, 'Number of days to look back', '30');
        parent::configure();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $days = (int)$input->getOption(self::OPTION_DAYS);
        if ($days < 1) {
            $output->writeln('<error>--days must be 1 or more.</error>');
            return 1;
        }

        $connection = $this->resource->getConnection();
        $customerTable = $this->resource->getTableName('customer_entity');
        $orderTable = $this->resource->getTableName('sales_order');
        $from = gmdate('Y-m-d H:i:s', time() - $days * 86400);

        $select = $connection->select()
            ->from(['e' => $customerTable], ['entity_id', 'created_at', 'email', 'firstname', 'lastname'])
            ->where('e.created_at >= ?', $from)
            ->where('NOT EXISTS (SELECT 1 FROM ' . $connection->quoteIdentifier($orderTable)
                . ' AS o WHERE o.customer_id = e.entity_id)')
            ->order('e.entity_id ASC');

        $rows = [];
        $statement = $connection->query($select);
        while ($row = $statement->fetch()) {
            $domain = DomainList::extractDomain((string)$row['email']);
            $reasons = [];
            if ($this->domainList->isDisposable($domain)) {
                $reasons[] = 'disposable domain';
            }
            if ($this->guard->nameHasUrl((string)$row['firstname']) || $this->guard->nameHasUrl((string)$row['lastname'])) {
                $reasons[] = 'link in name';
            }
            if ($reasons) {
                $rows[] = [$row['entity_id'], $row['created_at'], $domain, implode(', ', $reasons)];
            }
        }

        if (!$rows) {
            $output->writeln(sprintf('No suspect customers created in the last %d days.', $days));
            return 0;
        }

        $table = new Table($output);
        $table->setHeaders(['ID', 'Created at (UTC)', 'Email domain', 'Reason']);
        $table->setRows($rows);
        $table->render();
        $output->writeln(sprintf(
            '%d customer(s) found. Nothing was changed. Review them in Customers > All Customers before deleting.',
            count($rows)
        ));
        return 0;
    }
}
