import { useState, useEffect } from 'react';
import { useQuery } from "react-query";
import { useSetting } from '../components/SettingContext';
import { SettingsType } from '../Types';
const fetchData = async (api: string) => {
  if (api !== '') {
    const response = await fetch(api);
    const data = await response.json();
    return data;
  }
};

const useInspiration = () => {
  const { INSPIRATION_API, QUESTION_API } = useSetting() as SettingsType;
  const [isInspiration, setIsInspiration] = useState<boolean>(true);
  const api = isInspiration ? INSPIRATION_API : QUESTION_API;

  const { data, error, isLoading, refetch } = useQuery(
    ["inspiration", isInspiration],
    () => fetchData(api),
    {
      // Each action must trigger exactly one request. React Query's defaults
      // refetch on window focus and retry failed requests 3 times, which made
      // fetchData run more than once per action.
      retry: false,
      refetchOnWindowFocus: false,
      enabled: api !== '',
    }
  );

  function getByType(type = true) {
    console.log('getByType');
    if (type === isInspiration) {
      refetch();
    } else {
      setIsInspiration(type);
    }
  }

  const output = isInspiration ? `${data?.message} - ${data?.author}` : data?.prompt;

  function openWithPrompt(content: string) {
    // console.log(`clipboard: ${content}`);
    document.getElementById('addFormBtn')?.click();
    setTimeout(() => {
      const textareaInput = document.getElementById('addFormTextarea') as any;
      textareaInput?.focus();

      if (textareaInput)
        textareaInput.value = `\n\n----\n**${content}** #prompt  \n`;
      const textLength = textareaInput?.value.length || 0;
      textareaInput?.setSelectionRange(textLength, textLength);
    }, 100);
  }

  function checkKeyPressed(e: KeyboardEvent) {
    if (e.altKey && e.key === 'p') {
      console.log('alt populate keybinding');
      const target = document.getElementById('populateBtn') as any;
      target?.click();
    } else if (e.altKey && e.key === '[') {
      const target = document.getElementById('promptBtn') as any;
      target?.click();
    }
  }
  useEffect(() => {
    document.addEventListener('keydown', checkKeyPressed);
    return () => document.removeEventListener('keydown', checkKeyPressed);
  });

  return { output, isLoading, error, getByType, openWithPrompt }
};

export default useInspiration;
