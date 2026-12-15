<?php

/*
|--------------------------------------------------------------------------
| Race to the Stars: story chapters
|--------------------------------------------------------------------------
|
| The story is told in this order. Each chapter has a few "moments", and
| every moment is one query against the NASA Image and Video Library
| (https://images-api.nasa.gov). The app never bundles photos: every image
| shown comes from NASA's own CDN (images-assets.nasa.gov).
|
| Keys used by the app:
|   slug, era (years label), title, kicker, accent (Tailwind colour name),
|   intro (guided narration), outro (bridge to the next chapter),
|   moments[]: slug, title, caption, query, year_start, year_end
|
*/

return [

    'intro' => [
        'title' => 'Race to the Stars',
        'kicker' => 'A journey through human spaceflight, told with NASA\'s own photographs',
        'body' => 'In 1959 nobody had ever left the planet. Ten years later, people walked on the Moon. '
            .'Follow the story from the first tiny capsules to the rockets being built today, one '
            .'program at a time. Every photo on this site is loaded live from the NASA Image and Video Library.',
        // "Earthrise", Apollo 8, 24 December 1968. Shown as the hero photo.
        'hero_nasa_id' => 'as08-14-2383',
    ],

    'chapters' => [

        [
            'slug' => 'mercury-gemini',
            'era' => '1959 – 1966',
            'title' => 'Mercury & Gemini',
            'kicker' => 'Can a human even survive up there?',
            'accent' => 'amber',
            'intro' => 'America\'s first astronauts flew alone, in capsules barely bigger than a phone booth. '
                .'Mercury proved a person could reach orbit and come home. Gemini then put two astronauts '
                .'together and taught them the skills a Moon landing would need: spacewalks, long flights, '
                .'and meeting another spacecraft in orbit.',
            'outro' => 'With rendezvous and spacewalks mastered, the next target was 384,000 kilometres away.',
            'moments' => [
                ['slug' => 'mercury-seven', 'title' => 'The Mercury Seven', 'caption' => 'Seven test pilots chosen in 1959 to become the first American astronauts.', 'query' => 'mercury astronaut', 'year_start' => 1959, 'year_end' => 1963],
                ['slug' => 'friendship-7', 'title' => 'Friendship 7', 'caption' => 'John Glenn circles the Earth three times on 20 February 1962.', 'query' => 'friendship 7', 'year_start' => 1962, 'year_end' => 1962],
                ['slug' => 'gemini-spacewalk', 'title' => 'Stepping outside', 'caption' => 'Gemini crews learn to work outside the spacecraft.', 'query' => 'gemini EVA', 'year_start' => 1965, 'year_end' => 1966],
                ['slug' => 'gemini-rendezvous', 'title' => 'Rendezvous', 'caption' => 'Gemini 6 and Gemini 7 fly within a few metres of each other.', 'query' => 'gemini rendezvous', 'year_start' => 1965, 'year_end' => 1966],
            ],
        ],

        [
            'slug' => 'apollo',
            'era' => '1967 – 1972',
            'title' => 'Apollo',
            'kicker' => 'We choose to go to the Moon.',
            'accent' => 'sky',
            'intro' => 'Apollo began in tragedy with the Apollo 1 fire, then went further than anyone had before. '
                .'Apollo 8 circled the Moon at Christmas 1968, Apollo 11 landed in July 1969, and Apollo 13 '
                .'turned a disaster into a rescue. The last three missions drove an electric car across the lunar surface.',
            'outro' => 'After the Moon, NASA wanted a spacecraft that could fly again and again.',
            'moments' => [
                ['slug' => 'apollo-8', 'title' => 'Apollo 8', 'caption' => 'The first crew to leave Earth orbit and see the whole planet.', 'query' => 'apollo 8', 'year_start' => 1968, 'year_end' => 1969],
                ['slug' => 'apollo-11', 'title' => 'Apollo 11', 'caption' => 'Armstrong and Aldrin land at Tranquility Base on 20 July 1969.', 'query' => 'apollo 11', 'year_start' => 1969, 'year_end' => 1969],
                ['slug' => 'apollo-13', 'title' => 'Apollo 13', 'caption' => '"Houston, we\'ve had a problem." The crew makes it home.', 'query' => 'apollo 13', 'year_start' => 1970, 'year_end' => 1970],
                ['slug' => 'lunar-rover', 'title' => 'Driving on the Moon', 'caption' => 'The Lunar Roving Vehicle on Apollo 15, 16 and 17.', 'query' => 'lunar roving vehicle', 'year_start' => 1971, 'year_end' => 1972],
            ],
        ],

        [
            'slug' => 'space-shuttle',
            'era' => '1981 – 2011',
            'title' => 'Space Shuttle',
            'kicker' => 'A spaceship that lands like a plane.',
            'accent' => 'rose',
            'intro' => 'For thirty years the Space Shuttle was how Americans reached space. It launched like a rocket, '
                .'carried satellites and laboratories in its cargo bay, and glided home to a runway. It deployed the '
                .'Hubble Space Telescope and built most of the International Space Station, but it also lost two crews, '
                .'on Challenger and Columbia.',
            'outro' => 'The Shuttle\'s biggest job was building a permanent home in orbit.',
            'moments' => [
                ['slug' => 'sts-1', 'title' => 'STS-1: Columbia', 'caption' => 'The first Shuttle flight, 12 April 1981.', 'query' => 'STS-1 columbia', 'year_start' => 1981, 'year_end' => 1981],
                ['slug' => 'hubble', 'title' => 'Launching Hubble', 'caption' => 'Discovery releases the Hubble Space Telescope in 1990.', 'query' => 'hubble STS-31', 'year_start' => 1990, 'year_end' => 1990],
                ['slug' => 'shuttle-launches', 'title' => 'Liftoff', 'caption' => '135 missions from Kennedy Space Center.', 'query' => 'space shuttle launch', 'year_start' => 1981, 'year_end' => 2011],
                ['slug' => 'sts-135', 'title' => 'The final flight', 'caption' => 'Atlantis closes the program with STS-135 in July 2011.', 'query' => 'STS-135', 'year_start' => 2011, 'year_end' => 2011],
            ],
        ],

        [
            'slug' => 'iss',
            'era' => '1998 – today',
            'title' => 'International Space Station',
            'kicker' => 'People have lived in space every day since November 2000.',
            'accent' => 'emerald',
            'intro' => 'Fifteen countries built a laboratory the size of a football field, one module at a time. '
                .'Crews from around the world rotate through it, running experiments, fixing equipment on spacewalks, '
                .'and photographing the Earth sixteen times a day as they circle it.',
            'outro' => 'With decades of experience living in orbit, NASA is going back to the Moon, this time to stay.',
            'moments' => [
                ['slug' => 'iss-assembly', 'title' => 'Assembly', 'caption' => 'The station is built piece by piece from 1998 to 2011.', 'query' => 'ISS assembly', 'year_start' => 1998, 'year_end' => 2011],
                ['slug' => 'iss-spacewalks', 'title' => 'Spacewalks', 'caption' => 'Maintenance and upgrades on the outside of the station.', 'query' => 'spacewalk space station', 'year_start' => 1998, 'year_end' => 2025],
                ['slug' => 'iss-life', 'title' => 'Life on board', 'caption' => 'Expedition crews living and working in microgravity.', 'query' => 'expedition crew space station', 'year_start' => 2000, 'year_end' => 2025],
                ['slug' => 'iss-earth', 'title' => 'Earth from orbit', 'caption' => 'Our planet seen from 400 kilometres up.', 'query' => 'earth observation space station', 'year_start' => 2000, 'year_end' => 2025],
            ],
        ],

        [
            'slug' => 'artemis',
            'era' => '2019 – next',
            'title' => 'Artemis',
            'kicker' => 'Back to the Moon, and on to Mars.',
            'accent' => 'violet',
            'intro' => 'Artemis is NASA\'s return to the Moon. The giant Space Launch System rocket and the Orion '
                .'capsule flew around the Moon uncrewed on Artemis I in 2022. Artemis II carries astronauts around '
                .'the Moon again for the first time since 1972, and later missions aim to land near the lunar south pole.',
            'outro' => 'The race is not over. You have reached the end of the story, for now.',
            'moments' => [
                ['slug' => 'artemis-1', 'title' => 'Artemis I', 'caption' => 'An uncrewed Orion loops around the Moon in late 2022.', 'query' => 'artemis I launch', 'year_start' => 2022, 'year_end' => 2022],
                ['slug' => 'sls', 'title' => 'Space Launch System', 'caption' => 'The most powerful rocket NASA has flown.', 'query' => 'space launch system', 'year_start' => 2019, 'year_end' => 2026],
                ['slug' => 'orion', 'title' => 'Orion', 'caption' => 'The capsule built to carry crews into deep space.', 'query' => 'orion spacecraft', 'year_start' => 2019, 'year_end' => 2026],
                ['slug' => 'artemis-2-crew', 'title' => 'The Artemis II crew', 'caption' => 'Four astronauts, the first to fly to the Moon in more than fifty years.', 'query' => 'artemis II crew', 'year_start' => 2023, 'year_end' => 2026],
            ],
        ],

    ],

];
