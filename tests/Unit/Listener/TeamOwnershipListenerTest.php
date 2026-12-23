<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Forms\Tests\Unit\Listener;

use OCA\Circles\Events\ChangingCircleOwnerEvent;
use OCA\Circles\Events\CircleDestroyedEvent;
use OCA\Circles\Model\Circle;
use OCA\Circles\Model\Member;
use OCA\Forms\Db\Form;
use OCA\Forms\Db\FormMapper;
use OCA\Forms\Listener\TeamOwnershipListener;
use OCA\Forms\Service\CirclesService;
use OCA\Forms\Service\FormsService;
use Test\TestCase;

class TeamOwnershipListenerTest extends TestCase {
	public function testTeamOwnerChangeUpdatesTheAccountButKeepsTheTeam(): void {
		if (!class_exists(ChangingCircleOwnerEvent::class)) {
			$this->markTestSkipped('Team owner change event not available');
		}

		$circle = $this->createMock(Circle::class);
		$circle->method('getSingleId')->willReturn('team');
		$owner = $this->createMock(Member::class);
		$event = $this->createMock(ChangingCircleOwnerEvent::class);
		$event->method('getCircle')->willReturn($circle);
		$event->method('getNewOwner')->willReturn($owner);
		$circles = $this->createMock(CirclesService::class);
		$circles->method('cacheTeamOwner')->with('team', $owner)->willReturn('new');
		$form = Form::fromParams(['id' => 7, 'teamId' => 'team', 'ownerId' => 'old', 'lockedBy' => 'old', 'fileId' => 42]);
		$mapper = $this->createMock(FormMapper::class);
		$mapper->method('findByTeamId')->with('team')->willReturn([$form]);
		$mapper->expects($this->once())->method('update')->with($form);

		(new TeamOwnershipListener($mapper, $this->createMock(FormsService::class), $circles))->handle($event);

		$this->assertSame('team', $form->getTeamId());
		$this->assertSame('new', $form->getOwnerId());
		$this->assertNull($form->getLockedBy());
		$this->assertNull($form->getFileId());
	}

	public function testTeamDeletionUsesFormCleanup(): void {
		if (!class_exists(CircleDestroyedEvent::class)) {
			$this->markTestSkipped('Circles app not available');
		}

		$circle = $this->createMock(Circle::class);
		$circle->method('getSingleId')->willReturn('team');
		$event = $this->createMock(CircleDestroyedEvent::class);
		$event->method('getCircle')->willReturn($circle);
		$form = Form::fromParams(['id' => 7, 'teamId' => 'team']);
		$mapper = $this->createMock(FormMapper::class);
		$mapper->expects($this->once())->method('findByTeamId')->with('team')->willReturn([$form]);
		$service = $this->createMock(FormsService::class);
		$service->expects($this->once())->method('deleteForm')->with($form);

		(new TeamOwnershipListener($mapper, $service, $this->createMock(CirclesService::class)))->handle($event);
	}
}
