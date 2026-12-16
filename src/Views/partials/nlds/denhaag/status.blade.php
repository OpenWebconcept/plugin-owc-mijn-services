@php
	/**
	 * Exit when accessed directly.
	 *
	 * @package OWC_Mijn_Services
	 */
	if (!defined('ABSPATH')) {
	    exit();
	}

	use AchttienVijftien\Erling\Component;

	$steps = array_values($steps ?? []);

	// The number of steps is only known at runtime, so each one is put together from the parts of a step.
	Component::render('@gemeente-denhaag/process-steps/StepList', [
		'children' => Component::slot(function () use ($steps) {
			foreach ($steps as $index => $step) {
				$status = $step['status'] ?? 'not-checked';
				$next = $steps[$index + 1]['status'] ?? null;

				Component::render('@gemeente-denhaag/process-steps/Step', [
					...Component::when($status === 'current', ['appearance' => 'current', 'current' => true], ['appearance' => Component::enum(['not-checked', 'checked'], $status)]),
					'children' => Component::slot(function () use ($step, $status, $next) {
						Component::render('@gemeente-denhaag/process-steps/StepHeader', [
							'children' => Component::slot(function () use ($step, $status) {
								Component::render('@gemeente-denhaag/step-marker/StepMarker', [
									...Component::when($status === 'checked', ['appearance' => 'checked', 'children' => 'CheckedIcon'], ['appearance' => Component::enum(['not-checked', 'current'], $status)]),
								]);
								Component::render('@gemeente-denhaag/process-steps/StepHeading', [
									'appearance' => Component::enum(['not-checked', 'checked', 'current'], $status),
									'children' => fn() => $step['title'] ?? '',
								]);
							}),
						]);

						Component::render('@gemeente-denhaag/process-steps/StepBody', [
							'children' => Component::slot(function () use ($step, $status, $next) {
								if ($next !== null) {
									Component::render('@gemeente-denhaag/step-marker/StepMarkerConnector', [
										'from' => 'main',
										'to' => 'main',
										// The line to the next step takes the state of its own step, unless the next step is still to come.
										'appearance' => Component::enum(['not-checked', 'checked', 'current'], $next === 'not-checked' ? $next : $status),
									]);
								}

								if (!empty($step['meta'])) {
									Component::render('@gemeente-denhaag/process-steps/StepMeta', ['children' => fn() => $step['meta']]);
								}

								if (!empty($step['date'])) {
									Component::render('@gemeente-denhaag/process-steps/StepMeta', ['date' => true, 'children' => fn() => $step['date']]);
								}
							}),
						]);
					}),
				]);
			}
		}),
	]);
@endphp
