<?php

declare(strict_types=1);

namespace EveSrp\Service;

use Doctrine\ORM\EntityManagerInterface;
use EveSrp\Model\EsiType;
use EveSrp\Model\Request;
use EveSrp\Repository\EsiTypeRepository;
use EveSrp\Settings;

class KillMailService
{
    private const CARGO = 'Cargo';
    private const DRONE_BAY = 'Drone Bay';
    private const FIGHTER_BAY = 'Fighter Bay';
    private const HIGH_POWER_SLOT = 'High power slot';
    private const MEDIUM_POWER_SLOT = 'Medium power slot';
    private const LOW_POWER_SLOT = 'Low power slot';
    private const RIG_POWER_SLOT = 'Rig power slot';
    private const STRUCTURE_SERVICE_SLOT = 'Structure service slot';
    private const SUB_SYSTEM_SLOT = 'Sub system slot';
    private const IMPLANT = 'Implant';
    private const SHIP_HANGAR = 'Ship Hangar';
    private const FLEET_HANGAR = 'Fleet Hangar';
    private const SPECIALISED_FUEL_BAY = 'Specialised Fuel Bay';
    private const SPECIALISED_ORE_HOLD = 'Specialised Ore Hold/Mining Hold';
    private const SPECIALISED_GAS_HOLD = 'Specialised Gas Hold';
    private const SPECIALISED_ICE_HOLD = 'Specialised Ice Hold';
    #private const SPECIALISED_ASTEROID_HOLD = 'Specialised Asteroid Hold';
    private const SPECIALISED_MINERAL_HOLD = 'Specialised Mineral Hold';
    #private const SPECIALISED_SHIP_HOLD = 'Specialised Ship Hold';
    #private const SPECIALISED_INDUSTRIAL_SHIP_HOLD = 'Specialised Industrial Ship Hold';
    private const SPECIALISED_AMMO_HOLD = 'Specialised Ammo Hold';
    private const SPECIALISED_COMMAND_CENTER_HOLD = 'Specialised Command Center Hold';
    private const SPECIALISED_PLANETARY_COMMODITIES_HOLD = 'Specialised Planetary Commodities Hold';
    private const BOOSTER_BAY = 'Booster Hold';
    private const SUBSYSTEM_BAY = 'Subsystem Hold';
    private const FRIGATE_ESCAPE_BAY = 'Frigate escape bay Hangar';

    private string $esiBaseUrl;

    private array $slotGroups = [
        // see invFlags.yaml from SDE https://developers.eveonline.com/resource/resources
        5 => self::CARGO, # Cargo
        87 => self::DRONE_BAY, # DroneBay
        158 => self::FIGHTER_BAY, # FighterBay
        89 => self::IMPLANT, # Implant
        90 => self::SHIP_HANGAR, # ShipHangar
        155 => self::FLEET_HANGAR, # FleetHangar

        27 => self::HIGH_POWER_SLOT, # HiSlot0
        28 => self::HIGH_POWER_SLOT, # HiSlot1
        29 => self::HIGH_POWER_SLOT, # HiSlot2
        30 => self::HIGH_POWER_SLOT, # HiSlot3
        31 => self::HIGH_POWER_SLOT, # HiSlot4
        32 => self::HIGH_POWER_SLOT, # HiSlot5
        33 => self::HIGH_POWER_SLOT, # HiSlot6
        34 => self::HIGH_POWER_SLOT, # HiSlot7

        19 => self::MEDIUM_POWER_SLOT, # MedSlot0
        20 => self::MEDIUM_POWER_SLOT, # MedSlot1
        21 => self::MEDIUM_POWER_SLOT, # MedSlot2
        22 => self::MEDIUM_POWER_SLOT, # MedSlot3
        23 => self::MEDIUM_POWER_SLOT, # MedSlot4
        24 => self::MEDIUM_POWER_SLOT, # MedSlot5
        25 => self::MEDIUM_POWER_SLOT, # MedSlot6
        26 => self::MEDIUM_POWER_SLOT, # MedSlot7

        11 => self::LOW_POWER_SLOT, # LoSlot0
        12 => self::LOW_POWER_SLOT, # LoSlot1
        13 => self::LOW_POWER_SLOT, # LoSlot2
        14 => self::LOW_POWER_SLOT, # LoSlot3
        15 => self::LOW_POWER_SLOT, # LoSlot4
        16 => self::LOW_POWER_SLOT, # LoSlot5
        17 => self::LOW_POWER_SLOT, # LoSlot6
        18 => self::LOW_POWER_SLOT, # LoSlot7

        92 => self::RIG_POWER_SLOT, # RigSlot0
        93 => self::RIG_POWER_SLOT, # RigSlot1
        94 => self::RIG_POWER_SLOT, # RigSlot2

        164 => self::STRUCTURE_SERVICE_SLOT, # StructureServiceSlot0
        165 => self::STRUCTURE_SERVICE_SLOT, # StructureServiceSlot1
        166 => self::STRUCTURE_SERVICE_SLOT, # StructureServiceSlot2
        167 => self::STRUCTURE_SERVICE_SLOT, # StructureServiceSlot3
        168 => self::STRUCTURE_SERVICE_SLOT, # StructureServiceSlot4
        169 => self::STRUCTURE_SERVICE_SLOT, # StructureServiceSlot5
        170 => self::STRUCTURE_SERVICE_SLOT, # StructureServiceSlot6
        171 => self::STRUCTURE_SERVICE_SLOT, # StructureServiceSlot7

        125 => self::SUB_SYSTEM_SLOT, # SubSystem0
        126 => self::SUB_SYSTEM_SLOT, # SubSystem1
        127 => self::SUB_SYSTEM_SLOT, # SubSystem2
        128 => self::SUB_SYSTEM_SLOT, # SubSystem3

        133 => self::SPECIALISED_FUEL_BAY, # SpecialisedFuelBay
        134 => self::SPECIALISED_ORE_HOLD, # SpecialisedOreHold
        135 => self::SPECIALISED_GAS_HOLD, # SpecialisedGasHold
        181 => self::SPECIALISED_ICE_HOLD, # SpecialisedIceHold
        #182 => self::SPECIALISED_ASTEROID_HOLD, # SpecialisedAsteroidHold
        136 => self::SPECIALISED_MINERAL_HOLD, # SpecialisedMineralHold
        #138 => self::SPECIALISED_SHIP_HOLD, # SpecialisedShipHold
        #142 => self::SPECIALISED_INDUSTRIAL_SHIP_HOLD, # SpecialisedIndustrialShipHold
        143 => self::SPECIALISED_AMMO_HOLD, # SpecialisedAmmoHold
        148 => self::SPECIALISED_COMMAND_CENTER_HOLD, # SpecialisedCommandCenterHold
        149 => self::SPECIALISED_PLANETARY_COMMODITIES_HOLD, # SpecialisedPlanetaryCommoditiesHold

        176 => self::BOOSTER_BAY, # BoosterBay
        177 => self::SUBSYSTEM_BAY, # SubsystemBay
        179 => self::FRIGATE_ESCAPE_BAY, # FrigateEscapeBay
    ];

    private array $slotSort = [
        self::HIGH_POWER_SLOT,
        self::MEDIUM_POWER_SLOT,
        self::LOW_POWER_SLOT,
        self::RIG_POWER_SLOT,
        self::SUB_SYSTEM_SLOT,
        self::STRUCTURE_SERVICE_SLOT,
        self::CARGO,
        self::DRONE_BAY,
        self::FIGHTER_BAY,
        self::BOOSTER_BAY,
        self::SUBSYSTEM_BAY,
        self::SHIP_HANGAR,
        self::FLEET_HANGAR,
        self::FRIGATE_ESCAPE_BAY,
        self::SPECIALISED_FUEL_BAY,
        self::SPECIALISED_ORE_HOLD,
        self::SPECIALISED_GAS_HOLD,
        self::SPECIALISED_MINERAL_HOLD,
        self::SPECIALISED_AMMO_HOLD,
        self::SPECIALISED_COMMAND_CENTER_HOLD,
        self::SPECIALISED_PLANETARY_COMMODITIES_HOLD,
        self::SPECIALISED_ICE_HOLD,
        #self::SPECIALISED_ASTEROID_HOLD,
        #self::SPECIALISED_SHIP_HOLD,
        #self::SPECIALISED_INDUSTRIAL_SHIP_HOLD,
        self::IMPLANT,
    ];

    private array $multiSlots = [
        27 => 'HiSlot0',
        28 => 'HiSlot1',
        29 => 'HiSlot2',
        30 => 'HiSlot3',
        31 => 'HiSlot4',
        32 => 'HiSlot5',
        33 => 'HiSlot6',
        34 => 'HiSlot7',

        19 => 'MedSlot0',
        20 => 'MedSlot1',
        21 => 'MedSlot2',
        22 => 'MedSlot3',
        23 => 'MedSlot4',
        24 => 'MedSlot5',
        25 => 'MedSlot6',
        26 => 'MedSlot7',

        11 => 'LoSlot0',
        12 => 'LoSlot1',
        13 => 'LoSlot2',
        14 => 'LoSlot3',
        15 => 'LoSlot4',
        16 => 'LoSlot5',
        17 => 'LoSlot6',
        18 => 'LoSlot7',
    ];

    public function __construct(
        private ApiService $apiService,
        private EsiTypeRepository $esiTypeRepository,
        private EntityManagerInterface $entityManager,
        Settings $settings,
    ) {
        $this->esiBaseUrl = $settings['URLs']['esi'];
    }

    /**
     * Get missing ESI hash from zKillboard.
     */
    public function addMissingEsiHash(Request $srpRequest): void
    {
        if (!$srpRequest->getEsiHash()) {
            $esiHash = $this->apiService->getEsiHashFromZKillboard($srpRequest->getId());
            if ($esiHash) {
                $srpRequest->setEsiHash($esiHash);
                $this->entityManager->flush();
            }
        }
    }

    public function getKillMail(Request $request): \stdClass|string
    {
        if (!$request->getEsiHash()) {
            return 'Missing ESI link.';
        }

        $esiLink = $this->apiService->getEsiKillUrl($request->getId(), (string)$request->getEsiHash());
        $result = $this->apiService->getJsonData($esiLink);

        return $result ?: $this->apiService->getLastError();
    }

    public function sortItems(array $items, int $killMailId): array
    {
        $itemGroups = [];
        $unknown = [];
        foreach ($items as $item) {
            $groupName = $this->slotGroups[$item->flag] ?? null;
            $multiSlotName = $this->multiSlots[$item->flag] ?? null;
            if ($groupName && $multiSlotName) {
                // several items in the same slot, e.g. turret with ammo
                $itemGroups[$groupName][$multiSlotName][] = [
                    'item_type_id' => $item->item_type_id,
                    'item_type_name' => $this->getEsiTypeName($item->item_type_id),
                    'quantity_dropped' => $item->quantity_dropped ?? null,
                    'quantity_destroyed' => $item->quantity_destroyed ?? null,
                ];
            } elseif ($groupName) {
                // only one item per slot or hangars etc.
                $itemGroups[$groupName][][0] = [
                    'item_type_id' => $item->item_type_id,
                    'item_type_name' => $this->getEsiTypeName($item->item_type_id),
                    'quantity_dropped' => $item->quantity_dropped ?? null,
                    'quantity_destroyed' => $item->quantity_destroyed ?? null,
                ];
            } else {
                error_log(__METHOD__ . ': Unknown flag ' . $item->flag);
                $unknown[$item->flag][][0] = [
                    'item_type_id' => $item->item_type_id,
                    'item_type_name' => $this->getEsiTypeName($item->item_type_id),
                    'quantity_dropped' => $item->quantity_dropped ?? null,
                    'quantity_destroyed' => $item->quantity_destroyed ?? null,
                ];
            }
        }

        $result = [];

        // Sort groups.
        foreach ($this->slotSort as $sortValue) {
            foreach ($itemGroups as $groupName => $groupContent) {
                if ($sortValue === $groupName) {
                    // Sort multi slot items.
                    foreach ($groupContent as $indexOrMultiSlotName => $slotItems) {
                        if (is_string($indexOrMultiSlotName) && count($slotItems) > 1) {
                            // Simply set the item with the lower ID first, so at least they are always
                            // ordered the same way.
                            usort($slotItems, function ($a, $b) {
                                if ($a['item_type_id'] == $b['item_type_id']) {
                                    return 0;
                                }
                                return $a['item_type_id'] < $b['item_type_id'] ? -1 : 1;
                            });
                            $groupContent[$indexOrMultiSlotName] = $slotItems;
                        }
                    }

                    // Add group in result.
                    $result[$groupName] = $groupContent;
                }
            }
        }

        if (count($result) !== count($itemGroups)) {
            error_log(__METHOD__ . ": Missing an item group for $killMailId.");
        }

        return $result + $unknown;
    }

    private function getEsiTypeName(int $id): string
    {
        $type = $this->esiTypeRepository->find($id);

        if ($type === null) {
            $data = $this->apiService->getJsonData("$this->esiBaseUrl/universe/types/$id");
            if ($data) {
                $type = new EsiType();
                $type->setId($id)->setName($data->name);
                $this->entityManager->persist($type);
                $this->entityManager->flush();
            } else {
                return (string) $id;
            }
        }

        return $type->getName();
    }
}
