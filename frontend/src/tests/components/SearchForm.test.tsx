import { act, create } from 'react-test-renderer';
import { expect, it, vi } from 'vitest';
import SearchForm from '../../components/SearchForm';

vi.mock('../../components/YearMonthSelector', () => ({ default: () => null }));

it('searches all dates by default and restores open bounds after filtering', () => {
  const setParams = vi.fn();
  const form = create(<SearchForm params={{ resultsLimit: 50 }} setSearchParams={setParams} />);
  const submit = () => form.root.findByType('form').props.onSubmit({ preventDefault() {} });
  const click = (name: string) =>
    form.root.findAllByType('button').find(button => button.props.children === name)!.props.onClick();

  act(submit);
  expect(setParams).toHaveBeenLastCalledWith({ text: '', startDate: '', endDate: '', resultsLimit: 50 });
  act(() => click('3 mths'));
  const range = setParams.mock.calls.at(-1)![0];
  expect(range.startDate).toBeTruthy();
  expect(range.endDate).toBeTruthy();

  act(() => form.root.findByProps({ 'aria-label': 'Start Date' }).props.onChange({ target: { value: '' } }));
  expect(setParams).toHaveBeenLastCalledWith({ ...range, startDate: '' });
  act(() => click('All'));
  expect(setParams).toHaveBeenLastCalledWith({ ...range, startDate: '', endDate: '' });
  form.unmount();
});
