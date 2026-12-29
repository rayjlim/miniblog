import { useState, useRef, useEffect } from 'react';
import { SearchParamsType } from '../Types';

const FILTER_MODE_ALL = 0;
// const FILTER_MODE_TAGGED = 1;
// const FILTER_MODE_UNTAGGED = 2;
// const DEBOUNCE_TIME = 350;

const useSearchForm = (params: SearchParamsType, setSearchParams: (params: SearchParamsType) => void) => {

  const [searchFilter, setSearchFilter] = useState(FILTER_MODE_ALL);

  const startDate = useRef(params.startDate ?? '');
  const endDate = useRef(params.endDate ?? '');
  const searchText = useRef<HTMLInputElement>(null);

  function changeDate(date: string, type: string) {
    if (type === 'start') {
      startDate.current = date;
    } else {
      endDate.current = date;
    }
    setSearchParams({ ...params, startDate: startDate.current, endDate: endDate.current });
  }

  // const debouncedSearch = debounce(setParams, DEBOUNCE_TIME);
  const changeText = (e: React.FormEvent<HTMLFormElement>) => {
    e.preventDefault();
    const textInput = searchText?.current || { value: '' };
    setSearchParams({ ...params, text: textInput.value, startDate: startDate.current, endDate: endDate.current });
  }

  useEffect(() => {
    searchText.current?.focus();
  }, []);

  return { searchText, changeText, startDate, endDate, changeDate, searchFilter, setSearchFilter };

}

export default useSearchForm;
