<?php

namespace App\Command;

use App\Document\Session;
use Doctrine\ODM\MongoDB\DocumentManager;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
  name: 'app:seed:sessions',
  description: 'Seed the database with sample sessions'
)]
class SeedSessionsCommand extends Command
{
    public function __construct(private DocumentManager $dm)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption(
            'clear',
            null,
            InputOption::VALUE_NONE,
            'Drop existing sessions before seeding'
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if ($input->getOption('clear')) {
            $this->dm->getRepository(Session::class)
                ->createQueryBuilder()->remove()->getQuery()->execute();
            $io->note('Existing sessions cleared.');
        }

        $sessions = [
            [
                'language' => 'Anglais (TOEFL)',
                'date' => new \DateTime('-10 days'),
                'time' => '09:00',
                'location' => 'Paris 8e – Centre Langues',
                'totalSeats' => 20,
                'availableSeats' => 20,
            ],
            [
                'language' => 'Espagnol (DELE)',
                'date' => new \DateTime('+5 days'),
                'time' => '10:00',
                'location' => 'Lyon Part-Dieu – Institut Cervantes',
                'totalSeats' => 15,
                'availableSeats' => 0,
            ],
            [
                'language' => 'Allemand (Goethe B2)',
                'date' => new \DateTime('+7 days'),
                'time' => '14:00',
                'location' => 'Strasbourg – Goethe-Institut',
                'totalSeats' => 20,
                'availableSeats' => 1,
            ],
            [
                'language' => 'Français (TEF Canada)',
                'date' => new \DateTime('+9 days'),
                'time' => '08:30',
                'location' => 'Marseille – CCI Formation',
                'totalSeats' => 20,
                'availableSeats' => 2,
            ],
            [
                'language' => 'Anglais (TOEIC)',
                'date' => new \DateTime('+12 days'),
                'time' => '09:00',
                'location' => 'Paris 15e – Centre Examens',
                'totalSeats' => 20,
                'availableSeats' => 6,
            ],
            [
                'language' => 'Italien (CILS B1)',
                'date' => new \DateTime('+16 days'),
                'time' => '11:00',
                'location' => 'Nice – Institut Dante Alighieri',
                'totalSeats' => 20,
                'availableSeats' => 10,
            ],
            [
                'language' => 'Mandarin (HSK 4)',
                'date' => new \DateTime('+21 days'),
                'time' => '13:00',
                'location' => 'Paris 13e – Institut Confucius',
                'totalSeats' => 20,
                'availableSeats' => 18,
            ],
            [
                'language' => 'Portugais (CAPLE)',
                'date' => new \DateTime('+28 days'),
                'time' => '15:00',
                'location' => 'Bordeaux – Institut Camões',
                'totalSeats' => 30,
                'availableSeats' => 30,
            ],
            [
                'language' => 'Néerlandais (NT2)',
                'date' => new \DateTime('+35 days'),
                'time' => '10:00',
                'location' => 'Amsterdam – IN Amsterdam',
                'totalSeats' => 20,
                'availableSeats' => 15,
            ],
            [
                'language' => 'Russe (TORFL)',
                'date' => new \DateTime('+40 days'),
                'time' => '14:00',
                'location' => 'Moscow – Moscow State University',
                'totalSeats' => 20,
                'availableSeats' => 12,
            ],
            [
                'language' => 'Chinois (HSK 5)',
                'date' => new \DateTime('+45 days'),
                'time' => '09:30',
                'location' => 'Shanghai – Confucius Institute',
                'totalSeats' => 20,
                'availableSeats' => 8,
            ],
            [
                'language' => 'Japonais (JLPT N3)',
                'date' => new \DateTime('+50 days'),
                'time' => '13:00',
                'location' => 'Tokyo – Japan Foundation',
                'totalSeats' => 20,
                'availableSeats' => 5,
            ],
            [
                'language' => 'Coréen (TOPIK 4)',
                'date' => new \DateTime('+55 days'),
                'time' => '15:30',
                'location' => 'Séoul – King Sejong Institute',
                'totalSeats' => 20,
                'availableSeats' => 3,
            ],
            [
                'language' => 'Arabe (ALPT)',
                'date' => new \DateTime('+60 days'),
                'time' => '08:00',
                'location' => 'Cairo – Institut Arabe',
                'totalSeats' => 20,
                'availableSeats' => 11,
            ],
            [
                'language' => 'Turc (TOMER)',
                'date' => new \DateTime('+65 days'),
                'time' => '11:30',
                'location' => 'Istanbul – TÖMER',
                'totalSeats' => 20,
                'availableSeats' => 7,
            ],
        ];

        $count = 0;
        foreach ($sessions as $data) {
            $session = new Session();
            $session->setLanguage($data['language']);
            $session->setDate($data['date']);
            $session->setTime($data['time']);
            $session->setLocation($data['location']);
            $session->setTotalSeats($data['totalSeats']);
            $session->setAvailableSeats($data['availableSeats']);
            $this->dm->persist($session);
            $count++;
        }

        $this->dm->flush();
        $io->success("$count sessions créées avec succès.");

        return Command::SUCCESS;
    }
}
