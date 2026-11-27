<?php

namespace App\Controllers;

use App\Core\Controller;

class StayController extends Controller
{
    public function index(): void
    {
        $data = [
            'metaTitle' => 'Stay in Sri Lanka | 1, 2, 3, 4 Month Extended Stays - The Lankan Nomad',
            'metaDescription' => 'Make more room for Sri Lanka. Discover stays for one, two, three, or four months. Explore accommodation, transport, and local living support.',
            'activePage' => 'stay',

            'hero' => [
                'eyebrow' => 'YOUR TIME, YOUR LIFESTYLE',
                'headline' => 'Make more room for Sri Lanka.',
                'lead' => "Whether you're planning a few months by the ocean or a full year exploring island life, a longer stay gives you the opportunity to create your own routine and experience more of the country.\n\nLet's begin with the length of stay that works for you.",
                'cta' => 'Plan Your Stay'
            ],

            'options' => [
                [
                    'id' => '1-month',
                    'duration' => 'One Month',
                    'tag' => 'Option 01',
                    'headline' => 'One month to test the island rhythm.',
                    'desc' => 'Ideal for digital nomads and remote workers looking for a shorter journey—settle in quickly with reliable connectivity, comfortable living, and time to explore.',
                    'planning' => [
                        'Selecting a nomad-friendly base',
                        'Exploring ready-to-move-in accommodation',
                        'Checking high-speed internet and workspace options',
                        'Planning airport arrival and local transport',
                        'Discovering nearby cafés, beaches and experiences'
                    ],
                    'cta' => 'Plan a One-Month Stay',
                    'durationParam' => '1 month',
                    'image' => 'assets/images/srilanka/ahangama_coast.webp'
                ],
                [
                    'id' => '2-months',
                    'duration' => 'Two Months',
                    'tag' => 'Option 02',
                    'headline' => 'Two months to settle into island life.',
                    'desc' => 'Give yourself time to find your favourite coastal town or hill-country retreat, build a steady remote-work routine, and explore at a relaxed pace.',
                    'planning' => [
                        'Choosing a home base or two-stop itinerary',
                        'Exploring furnished accommodation for two months',
                        'Setting up reliable internet and workspace',
                        'Arranging arrival transfers and local transport',
                        'Curating weekend trips and local experiences'
                    ],
                    'cta' => 'Plan a Two-Month Stay',
                    'durationParam' => '2 months',
                    'image' => 'assets/images/srilanka/weligama_beach.webp'
                ],
                [
                    'id' => '3-months',
                    'duration' => 'Three Months',
                    'tag' => 'Option 03 &bull; Most Popular',
                    'headline' => 'Three months to discover a different rhythm.',
                    'desc' => 'Spend more time in one place, explore your surroundings and enjoy the freedom to discover Sri Lanka beyond a short holiday.',
                    'planning' => [
                        'Selecting a suitable destination',
                        'Exploring available accommodation',
                        'Planning arrival and local transport',
                        'Identifying everyday essentials',
                        'Finding activities and experiences that interest you'
                    ],
                    'cta' => 'Plan a Three-Month Stay',
                    'durationParam' => '3 months',
                    'highlight' => true,
                    'image' => 'assets/images/srilanka/nine_arch_bridge.webp'
                ],
                [
                    'id' => '4-months',
                    'duration' => 'Four Months',
                    'tag' => 'Option 04',
                    'headline' => 'Four months to experience more of the island.',
                    'desc' => 'A four-month stay gives you time to experience different regions, develop familiar routines and explore more of Sri Lanka\'s landscapes, communities and culture.',
                    'planning' => [
                        'Longer-term accommodation enquiries',
                        'Reviewing location and lifestyle needs',
                        'Considering transport and essential facilities',
                        'Planning everyday living arrangements',
                        'Identifying relevant visa and documentation questions to verify with official sources'
                    ],
                    'cta' => 'Plan a Four-Month Stay',
                    'durationParam' => '4 months',
                    'image' => 'assets/images/srilanka/sigiriya.webp'
                ]
            ],

            'whatCanBeArranged' => [
                'lead' => 'The details depend on your circumstances and the options available. Your enquiry can cover accommodation, arrival transfers, transport, everyday living support, local experiences and remote-work requirements.',
                'disclaimer' => 'No arrangement is confirmed until availability, terms, costs and responsibilities have been agreed.'
            ],

            'importantInfo' => [
                'lead' => 'Entry conditions, visas, permitted activities and length-of-stay rules depend on your nationality and circumstances. Check the latest requirements through official Sri Lankan immigration sources before making travel commitments.',
                'legalNote' => 'The Lankan Nomad does not replace legal, immigration or tax advice.'
            ]
        ];

        $this->render('pages/stay', $data);
    }
}

